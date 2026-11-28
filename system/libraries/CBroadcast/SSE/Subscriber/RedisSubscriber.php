<?php

class CBroadcast_SSE_Subscriber_RedisSubscriber implements CBroadcast_SSE_Contract_ServerSentEventSubscriberInterface {
    public function start(Closure $onMessage, CHTTP_Request $request) {
        $redisConnectionName = CF::config('broadcast.connections.sse.connection');

        /** @var \CRedis_Connection_PhpRedisConnection|\CRedis_Connection_PredisConnection $connection */
        $connection = CRedis::instance()->connection("{$redisConnectionName}");

        register_shutdown_function(function () use ($request, $connection) {
            if (connection_aborted()) {
                c::event(new CBroadcast_SSE_Event_SseConnectionClosedEvent($request->user(), $request->header('X-Socket-Id')));
            }

            $connection->disconnect();
        });

        $maxLifetime = (int) CF::config('broadcast.sse.max_lifetime', 300);
        $deadline = $maxLifetime > 0 ? time() + $maxLifetime : null;
        if ($deadline !== null && $connection->client() instanceof Redis) {
            $connection->client()->setOption(Redis::OPT_READ_TIMEOUT, $maxLifetime);
        }
        $expired = new RuntimeException('sse lifetime reached');

        try {
            $connection->psubscribe('*', function ($message, $channel) use ($onMessage, $deadline, $expired, $connection) {
                $onMessage($message, $channel);
                if ($deadline !== null && time() >= $deadline) {
                    // phpredis keeps reading after a callback exception, so unsubscribe instead.
                    if ($connection->client() instanceof Redis) {
                        $connection->client()->punsubscribe(['*']);

                        return;
                    }

                    throw $expired;
                }
            });
        } catch (RedisException $e) {
            // Idle read timeout or dropped connection: end the stream, EventSource reconnects with Last-Event-ID.
            if (stripos($e->getMessage(), 'read error') === false) {
                throw $e;
            }
        } catch (RuntimeException $e) {
            if ($e !== $expired) {
                throw $e;
            }
        }
    }
}
