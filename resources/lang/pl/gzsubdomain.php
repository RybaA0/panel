<?php

/**
 * Contains all Polish translations for GZ Subdomain system.
 */
return [
    'subdomain' => [
        'created' => 'Subdomena została pomyślnie utworzona.',
        'deleted' => 'Subdomena została pomyślnie usunięta.',
        'updated' => 'Subdomena została pomyślnie zaktualizowana.',
        'synced' => 'Rekord DNS subdomeny został zsynchronizowany.',
        'not_found' => 'Subdomena nie została znaleziona.',
        'already_exists' => 'Ta subdomena już istnieje.',
        'limit_reached' => 'Osiągnięto limit subdomen dla tego serwera (maksymalnie :max).',
        'invalid_format' => 'Nieprawidłowy format subdomeny. Dozwolone są tylko litery, cyfry i myślniki.',
        'reserved' => 'Ta nazwa subdomeny jest zarezerwowana i nie może być użyta.',
        'cloudflare_error' => 'Błąd Cloudflare: :message',
        'dns_creation_failed' => 'Nie udało się utworzyć rekordu DNS w Cloudflare.',
        'dns_deletion_failed' => 'Nie udało się usunąć rekordu DNS z Cloudflare.',
        'server_not_found' => 'Serwer nie został znaleziony.',
    ],
    'domain' => [
        'created' => 'Domena została pomyślnie dodana.',
        'updated' => 'Domena została pomyślnie zaktualizowana.',
        'deleted' => 'Domena została pomyślnie usunięta.',
        'not_found' => 'Domena nie została znaleziona.',
        'already_exists' => 'Ta domena już istnieje w systemie.',
        'has_subdomains' => 'Nie można usunąć domeny, która ma aktywne subdomeny.',
        'invalid_zone' => 'Nieprawidłowy Zone ID Cloudflare.',
        'zone_not_found' => 'Nie znaleziono strefy w Cloudflare dla tej domeny.',
    ],
    'settings' => [
        'saved' => 'Ustawienia zostały pomyślnie zapisane.',
        'cloudflare_connected' => 'Połączenie z Cloudflare zakończone sukcesem!',
        'cloudflare_failed' => 'Nie udało się połączyć z Cloudflare. Sprawdź swój API Token.',
    ],
    'validation' => [
        'subdomain_required' => 'Nazwa subdomeny jest wymagana.',
        'subdomain_alpha_dash' => 'Subdomena może zawierać tylko litery, cyfry, myślniki i podkreślenia.',
        'subdomain_max' => 'Subdomena nie może być dłuższa niż :max znaków.',
        'subdomain_min' => 'Subdomena musi mieć co najmniej :min znaków.',
        'domain_required' => 'Domena jest wymagana.',
        'domain_exists' => 'Wybrana domena nie istnieje.',
        'zone_id_required' => 'Zone ID Cloudflare jest wymagane.',
        'api_token_required' => 'API Token Cloudflare jest wymagany.',
    ],
    'notifications' => [
        'subdomain_created' => ':user utworzył subdomenę :subdomain.:domain dla serwera :server',
        'subdomain_deleted' => ':user usunął subdomenę :subdomain.:domain z serwera :server',
        'domain_added' => 'Administrator dodał nową domenę: :domain',
        'domain_removed' => 'Administrator usunął domenę: :domain',
    ],
    'admin' => [
        'title' => 'GZ Subdomain',
        'description' => 'Zarządzaj subdomenami i integracją z Cloudflare',
        'settings' => [
            'title' => 'Ustawienia',
            'enabled' => 'System subdomen włączony',
            'disabled' => 'System subdomen wyłączony',
            'cloudflare_token' => 'Token API Cloudflare',
            'max_per_server' => 'Maks. subdomen na serwer',
            'discord_notifications' => 'Powiadomienia Discord',
        ],
        'domains' => [
            'title' => 'Dostępne domeny',
            'add' => 'Dodaj domenę',
            'edit' => 'Edytuj domenę',
            'delete' => 'Usuń domenę',
            'active' => 'Aktywna',
            'inactive' => 'Nieaktywna',
            'zone_id' => 'Zone ID',
            'subdomains_count' => 'Liczba subdomen',
        ],
        'subdomains' => [
            'title' => 'Wszystkie subdomeny',
            'sync' => 'Synchronizuj DNS',
            'delete' => 'Usuń subdomenę',
            'server' => 'Serwer',
            'created_by' => 'Utworzono przez',
        ],
    ],
];