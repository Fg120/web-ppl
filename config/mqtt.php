<?php

use PhpMqtt\Client\MqttClient;

return [

    /*
    |--------------------------------------------------------------------------
    | Default MQTT Connection
    |--------------------------------------------------------------------------
    */

    'default_connection' => 'default',

    /*
    |--------------------------------------------------------------------------
    | MQTT Connections
    |--------------------------------------------------------------------------
    */

    'connections' => [
        'default' => [
            'host' => env('MQTT_HOST', 'localhost'),
            'port' => (int) env('MQTT_PORT', 8883),
            'protocol' => MqttClient::MQTT_3_1_1,
            'client_id' => env('MQTT_CLIENT_ID', 'web-ppl-subscriber-'.rand(1000, 9999)),
            'use_clean_session' => env('MQTT_CLEAN_SESSION', true),
            'enable_logging' => env('MQTT_ENABLE_LOGGING', true),
            'connection_settings' => [
                'tls' => [
                    'enabled' => env('MQTT_TLS_ENABLED', true),
                    'allow_self_signed_certificate' => env('MQTT_TLS_ALLOW_SELF_SIGNED_CERT', false),
                    'verify_peer' => env('MQTT_TLS_VERIFY_PEER', true),
                    'verify_peer_name' => env('MQTT_TLS_VERIFY_PEER_NAME', true),
                    'ca_file' => env('MQTT_TLS_CA_FILE'),
                    'ca_path' => env('MQTT_TLS_CA_PATH'),
                    'client_certificate_file' => env('MQTT_TLS_CLIENT_CERT_FILE'),
                    'client_certificate_key_file' => env('MQTT_TLS_CLIENT_CERT_KEY_FILE'),
                    'client_certificate_key_passphrase' => env('MQTT_TLS_CLIENT_CERT_KEY_PASSPHRASE'),
                    'alpn' => env('MQTT_TLS_ALPN'),
                ],
                'auth' => [
                    // Keep compatibility with existing project env naming.
                    'username' => env('MQTT_USERNAME', env('MQTT_AUTH_USERNAME')),
                    'password' => env('MQTT_PASSWORD', env('MQTT_AUTH_PASSWORD')),
                ],
                'keep_alive_interval' => 60,
                'connect_timeout' => 60,
                'socket_timeout' => 5,
                'resend_timeout' => 10,
                'last_will' => [
                    'topic' => env('MQTT_LAST_WILL_TOPIC'),
                    'message' => env('MQTT_LAST_WILL_MESSAGE'),
                    'quality_of_service' => env('MQTT_LAST_WILL_QUALITY_OF_SERVICE', 0),
                    'retain' => env('MQTT_LAST_WILL_RETAIN', false),
                ],
            ],
        ],
    ],

];
