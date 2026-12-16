<?php

use App\Models\WhatsappMessage;
use App\Services\WhatsappGatewayService;

it('resolves group name and sender contact name for incoming group messages', function () {
    $msg = new WhatsappMessage([
        'event' => 'message.incoming',
        'from' => '88038340300942',
        'body' => 'Saya suruh bantu upload',
        'payload' => [
            'direction' => 'incoming',
            'push_name' => 'Saiful Arif',
            'from_jid' => '88038340300942@lid',
            'chat_jid' => '6289601566813-1592811677@g.us',
            'chat_name' => 'PT.GMDP - ABIY NISSA NET',
            'is_group' => true,
        ],
    ]);

    $target = WhatsappGatewayService::resolveMessageTarget($msg, [
        'contacts' => [],
        'groups' => [],
        'lid_to_phone' => [],
    ]);

    expect($target['is_group'])->toBeTrue()
        ->and($target['group_name'])->toBe('PT.GMDP - ABIY NISSA NET')
        ->and($target['contact_name'])->toBe('Saiful Arif')
        ->and($target['display_name'])->toBe('PT.GMDP - ABIY NISSA NET');
});

it('resolves outgoing lid contact name and phone from gateway directory', function () {
    $msg = new WhatsappMessage([
        'event' => 'message.outgoing',
        'from' => '52514632278030',
        'body' => 'selamat pagi',
        'payload' => [
            'direction' => 'outgoing',
            'chat_jid' => '52514632278030@lid',
            'chat_name' => null,
            'is_group' => false,
        ],
    ]);

    $target = WhatsappGatewayService::resolveMessageTarget($msg, [
        'contacts' => [
            '6281234567890' => 'Budi NOC',
        ],
        'groups' => [],
        'lid_to_phone' => [
            '52514632278030@lid' => '6281234567890',
        ],
    ]);

    expect($target['is_group'])->toBeFalse()
        ->and($target['contact_name'])->toBe('Budi NOC')
        ->and($target['display_name'])->toBe('Budi NOC')
        ->and($target['identifier'])->toBe('+6281234567890');
});

it('detects group from payload chat_id and resolves group name from directory', function () {
    $msg = new WhatsappMessage([
        'event' => 'message.sent',
        'from' => '6281272727953',
        'body' => 'Selamat Pagi',
        'payload' => [
            'direction' => 'outgoing',
            'chat_id' => '120363024829104812@g.us',
        ],
    ]);

    $target = WhatsappGatewayService::resolveMessageTarget($msg, [
        'contacts' => [],
        'groups' => [
            '120363024829104812@g.us' => 'SuperNOC Shift Handover',
        ],
        'lid_to_phone' => [],
    ]);

    expect($target['is_group'])->toBeTrue()
        ->and($target['group_name'])->toBe('SuperNOC Shift Handover')
        ->and($target['display_name'])->toBe('SuperNOC Shift Handover');
});
