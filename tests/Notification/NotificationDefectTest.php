<?php

use PHPUnit\Framework\TestCase;

class NotificationDefectObserverForTest {
    /**
     * @param mixed $message
     */
    public function sending($message) {
    }
}

/**
 * CNotification: event message lama tidak lagi fatal, channel/vendor tak dikenal melempar
 * subclass CNotification_Exception yang tetap tertangkap catch (Exception).
 */
class NotificationDefectTest extends TestCase {
    protected function tearDown(): void {
        CNotification_Message_Slack::unsetEventDispatcher();
        parent::tearDown();
    }

    public function testMessageEventRegistrationDoesNotFatal() {
        CNotification_Message_Slack::observe(NotificationDefectObserverForTest::class);
        CNotification_Message_Slack::sent(function () {
        });
        CNotification_Message_Slack::flushEventListeners();

        $this->assertInstanceOf(CEvent_Dispatcher::class, CNotification_Message_Slack::getEventDispatcher());
    }

    public function testUnknownChannelThrowsChannelNotFound() {
        try {
            CNotification::manager()->channel('Telegram');
            $this->fail('harus melempar');
        } catch (Exception $e) {
            $this->assertInstanceOf(CNotification_Exception_ChannelNotFoundException::class, $e);
            $this->assertSame('Channel Telegram is not available', $e->getMessage());
        }
    }

    public function testUnknownVendorThrowsVendorNotFound() {
        $this->expectException(CNotification_Exception_VendorNotFoundException::class);

        CNotification::manager()->createMessage('pigeon');
    }
}
