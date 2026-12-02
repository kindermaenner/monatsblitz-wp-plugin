<?php

declare(strict_types=1);

use Monatsblitz\Admin\Admin;

it('registers admin hooks on init', function () {
    Admin::init();

    expect($GLOBALS['mb_test_actions'])->toHaveCount(3);
    expect($GLOBALS['mb_test_actions'][0]['hook'])->toBe('admin_menu');
    expect($GLOBALS['mb_test_actions'][1]['hook'])->toBe('admin_init');
    expect($GLOBALS['mb_test_actions'][0]['callback'][0])->toBe(Admin::class);
    expect($GLOBALS['mb_test_actions'][0]['callback'][1])->toBe('register_menu');
    expect($GLOBALS['mb_test_actions'][2]['hook'])->toBe('admin_enqueue_scripts');
    expect($GLOBALS['mb_test_actions'][2]['callback'][0])->toBe(Admin::class);
    expect($GLOBALS['mb_test_actions'][2]['callback'][1])->toBe('enqueue_admin_assets');
});

it('registers settings inside admin_init callback', function () {
    Admin::init();

    $adminInit = $GLOBALS['mb_test_actions'][1]['callback'];
    $adminInit();

    expect($GLOBALS['mb_test_settings'])->toHaveCount(13);
    expect($GLOBALS['mb_test_settings'][0])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_author']);
    expect($GLOBALS['mb_test_settings'][1])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_template']);
    expect($GLOBALS['mb_test_settings'][2])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_template_non_ranking']);
    expect($GLOBALS['mb_test_settings'][3])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_template_static_page']);
    expect($GLOBALS['mb_test_settings'][4])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_blitz_modes']);
    expect($GLOBALS['mb_test_settings'][5])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_api_key']);
    expect($GLOBALS['mb_test_settings'][6])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_maintenance_api_key']);
    expect($GLOBALS['mb_test_settings'][7])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_hide_january_overview']);
    expect($GLOBALS['mb_test_settings'][8])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_default_mode_type']);
    expect($GLOBALS['mb_test_settings'][9])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_default_fixed_mode']);
    expect($GLOBALS['mb_test_settings'][10])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_default_rotation_modes']);
    expect($GLOBALS['mb_test_settings'][11])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_rufname_display']);
    expect($GLOBALS['mb_test_settings'][12])->toBe(['group' => 'monatsblitz_settings', 'name' => 'monatsblitz_max_counted_tournaments']);
});

it('registers main menu and settings submenu', function () {
    Admin::register_menu();

    expect($GLOBALS['mb_test_menu_pages'])->toHaveCount(1);
    expect($GLOBALS['mb_test_menu_pages'][0]['menu_slug'])->toBe('monatsblitz');
    expect($GLOBALS['mb_test_menu_pages'][0]['callback'][1])->toBe('render_settings_page');

    expect($GLOBALS['mb_test_submenu_pages'])->toHaveCount(2);
    expect($GLOBALS['mb_test_submenu_pages'][0]['menu_slug'])->toBe('monatsblitz');
    expect($GLOBALS['mb_test_submenu_pages'][0]['menu_title'])->toBe('Einstellungen');
    expect($GLOBALS['mb_test_submenu_pages'][0]['callback'][1])->toBe('render_settings_page');

    expect($GLOBALS['mb_test_submenu_pages'][1]['menu_slug'])->toBe('monatsblitz-tables');
    expect($GLOBALS['mb_test_submenu_pages'][1]['menu_title'])->toBe('Tabellen');
    expect($GLOBALS['mb_test_submenu_pages'][1]['callback'][1])->toBe('render_tables_page');
});

it('renders settings page with stored values', function () {
    $GLOBALS['mb_test_options']['monatsblitz_author'] = 2;
    $GLOBALS['mb_test_options']['monatsblitz_template'] = 'Template A';
    $GLOBALS['mb_test_options']['monatsblitz_api_key'] = 'key-123';
    $GLOBALS['mb_test_options']['monatsblitz_max_counted_tournaments'] = '5';

    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($html)->toContain('Monatsblitz');
    expect($html)->toContain('Template A');
    expect($html)->toContain('key-123');
    expect($html)->toContain('name="monatsblitz_author"');
    expect($html)->toContain('name="monatsblitz_template"');
    expect($html)->toContain('name="monatsblitz_template_static_page"');
    expect($html)->toContain('name="monatsblitz_blitz_modes"');
    expect($html)->toContain('name="monatsblitz_max_counted_tournaments" value="5"');
    expect($html)->toContain('name="monatsblitz_hide_january_overview"');
    expect($html)->toContain('name="monatsblitz_default_mode_type"');
    expect($html)->toContain('name="monatsblitz_default_fixed_mode"');
    expect($html)->toContain('name="monatsblitz_default_rotation_modes[]"');
    expect($html)->toContain('App-Einrichtung per QR-Code');
    expect($html)->toContain('id="monatsblitz-qrcode"');
    expect($html)->toContain('https://example.test');
});

it('embeds fixed mode preselection in qr payload', function () {
    $GLOBALS['mb_test_options']['monatsblitz_api_key'] = 'key-123';
    $GLOBALS['mb_test_options']['monatsblitz_default_mode_type'] = 'fixed';
    $GLOBALS['mb_test_options']['monatsblitz_default_fixed_mode'] = '3+2';

    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($html)->toContain('mode_type');
    expect($html)->toContain('fixed');
    expect($html)->toContain('fixed_mode');
    expect($html)->toContain('3+2');
    expect($html)->toContain('Fest (<code>3+2</code>)');
});

it('embeds rotation mode preselection in qr payload', function () {
    $GLOBALS['mb_test_options']['monatsblitz_api_key'] = 'key-123';
    $GLOBALS['mb_test_options']['monatsblitz_default_mode_type'] = 'rotation';
    $GLOBALS['mb_test_options']['monatsblitz_default_rotation_modes'] = ['3+2', '5+0'];

    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($html)->toContain('mode_type');
    expect($html)->toContain('rotation');
    expect($html)->toContain('rotation_modes');
    expect($html)->toContain('3+2');
    expect($html)->toContain('5+0');
    expect($html)->toContain('Rotation (<code>3+2, 5+0</code>)');
});

it('renders mode preselection rows with toggle ids and script', function () {
    $GLOBALS['mb_test_options']['monatsblitz_api_key'] = 'key-123';
    $GLOBALS['mb_test_options']['monatsblitz_default_mode_type'] = 'none';

    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($html)->toContain('id="monatsblitz_default_mode_type"');
    expect($html)->toContain('id="row_monatsblitz_default_fixed_mode"');
    expect($html)->toContain('id="row_monatsblitz_default_rotation_modes"');
    expect($html)->toContain('updateModePreselection');
});

it('renders settings page prompt to generate key when api key is missing', function () {
    $GLOBALS['mb_test_options']['monatsblitz_api_key'] = '';

    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($html)->toContain('App-Einrichtung per QR-Code');
    expect($html)->toContain('Bitte generiere zuerst');
    expect($html)->not->toContain('id="monatsblitz-qrcode"');
});

it('enqueues qrcode script only on settings page', function () {
    Admin::enqueue_admin_assets('monatsblitz_page_monatsblitz-tables');
    expect($GLOBALS['mb_test_enqueued_scripts'])->toBeEmpty();

    Admin::enqueue_admin_assets('toplevel_page_monatsblitz');
    expect($GLOBALS['mb_test_enqueued_scripts'])->toHaveCount(1);
    expect($GLOBALS['mb_test_enqueued_scripts'][0]['handle'])->toBe('monatsblitz-qrcode');
    expect($GLOBALS['mb_test_enqueued_scripts'][0]['src'])->toContain('assets/js/qrcode.min.js');

    $GLOBALS['mb_test_enqueued_scripts'] = [];
    Admin::enqueue_admin_assets('monatsblitz_page_monatsblitz-settings');
    expect($GLOBALS['mb_test_enqueued_scripts'])->toHaveCount(1);
    expect($GLOBALS['mb_test_enqueued_scripts'][0]['handle'])->toBe('monatsblitz-qrcode');
});

it('generates and stores a new api key from settings page', function () {
    $_POST['monatsblitz_generate_key'] = '1';

    ob_start();
    Admin::render_settings_page();
    ob_end_clean();

    expect($GLOBALS['mb_test_updated_options'])->toHaveKey('monatsblitz_api_key');
    expect(strlen($GLOBALS['mb_test_updated_options']['monatsblitz_api_key']))->toBe(32);
});

it('generates and stores a new maintenance api key from settings page', function () {
    $_POST['monatsblitz_generate_maintenance_key'] = '1';

    ob_start();
    Admin::render_settings_page();
    ob_end_clean();

    expect($GLOBALS['mb_test_updated_options'])->toHaveKey('monatsblitz_maintenance_api_key');
    expect(strlen($GLOBALS['mb_test_updated_options']['monatsblitz_maintenance_api_key']))->toBe(32);
});

it('ensures generated api key and maintenance key are not identical', function () {
    $GLOBALS['mb_test_options']['monatsblitz_api_key'] = 'testkey_1_xxxxxxxxxxxxxxxxxxxxxxxx';
    $_POST['monatsblitz_generate_maintenance_key'] = '1';

    ob_start();
    Admin::render_settings_page();
    ob_end_clean();

    $maintKey = $GLOBALS['mb_test_updated_options']['monatsblitz_maintenance_api_key'];
    expect($maintKey)->not->toBe($GLOBALS['mb_test_options']['monatsblitz_api_key']);
});

it('renders update section on settings page', function () {
    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($html)->toContain('Plugin-Aktualisierung');
    expect($html)->toContain('name="monatsblitz_check_update"');
    expect($html)->toContain('Auf Aktualisierungen prüfen');
});

it('triggers update check and displays message when check button is submitted without updater instance', function () {
    $_POST['monatsblitz_check_update'] = '1';

    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($GLOBALS['mb_test_deleted_site_transients'])->toContain('monatsblitz_plugin_update');
    expect($html)->toContain('Update-Cache wurde erfolgreich geleert');
});

it('triggers update check and displays version status when updater instance is present', function () {
    $updater = new \Monatsblitz\Update\PluginUpdater(
        '/var/www/wp-content/plugins/monatsblitz/monatsblitz.php',
        '0.9.0',
        'https://kindermaenner.de/plugin-updates/monatsblitz/manifest.json'
    );
    $GLOBALS['mb_test_remote_response'] = [
        'code' => 200,
        'body' => json_encode([
            'slug' => 'monatsblitz',
            'version' => '0.9.0',
            'download_url' => 'https://kindermaenner.de/plugin-updates/monatsblitz/versions/v0.9.0/monatsblitz.zip',
            'checksum_sha256' => str_repeat('b', 64),
        ]),
    ];
    $_POST['monatsblitz_check_update'] = '1';

    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($html)->toContain('Das Plugin ist auf dem neuesten Stand');
});

it('renders dashboard overview table', function () {
    global $wpdb;

    $GLOBALS['mb_test_options']['monatsblitz_db_version'] = '1.3';
    $wpdb->get_var_queue = ['yes', 4, 'yes', 2, 'yes', 12, null, 'yes', 7];

    ob_start();
    Admin::render_page();
    $html = ob_get_clean();

    expect($html)->toContain('Monatsblitz Übersicht');
    expect($html)->toContain('Datenbank-Version:');
    expect($html)->toContain('1.3');
    expect($html)->toContain('Plugin-Schema: 1.4');
    expect($html)->toContain('vorhanden');
    expect($html)->toContain('fehlt');
    expect($html)->toContain('wp_monatsblitz_players');
    expect($html)->toContain('wp_monatsblitz_tournament_players');
});

it('renders table detail when table is requested', function () {
    global $wpdb;

    $_GET['table'] = 'players';
    $wpdb->results = [
        ['id' => 1, 'forename' => 'Max', 'surname' => 'Muster']
    ];

    ob_start();
    Admin::render_page();
    $html = ob_get_clean();

    expect($html)->toContain('Detailansicht');
    expect($html)->toContain('Zurück');
    expect($html)->toContain('Max');
});

it('shows empty message when detail table has no rows', function () {
    global $wpdb;

    $_GET['table'] = 'players';
    $wpdb->results = [];

    ob_start();
    Admin::render_page();
    $html = ob_get_clean();

    expect($html)->toContain('Keine Einträge vorhanden.');
});

it('does not reset tables when user lacks capability', function () {
    global $wpdb;

    $_POST['monatsblitz_action'] = 'reset_tables';
    $_POST['_wpnonce'] = 'nonce';
    $GLOBALS['mb_test_current_user_can'] = false;

    ob_start();
    Admin::render_page();
    ob_end_clean();

    expect($wpdb->queries)->toHaveCount(0);
});

it('shows security error when nonce is invalid', function () {
    global $wpdb;

    $_POST['monatsblitz_action'] = 'reset_tables';
    $_POST['_wpnonce'] = 'nonce';
    $GLOBALS['mb_test_nonce_valid'] = false;

    ob_start();
    Admin::render_page();
    $html = ob_get_clean();

    expect($html)->toContain('Security check failed');
    expect($wpdb->queries)->toHaveCount(0);
});

it('resets tables when action is valid', function () {
    global $wpdb;

    $_POST['monatsblitz_action'] = 'reset_tables';
    $_POST['_wpnonce'] = 'nonce';
    $GLOBALS['mb_test_current_user_can'] = true;
    $GLOBALS['mb_test_nonce_valid'] = true;

    ob_start();
    Admin::render_page();
    $html = ob_get_clean();

    expect($html)->toContain('Tabellen wurden neu erstellt');
    expect(in_array('DROP TABLE IF EXISTS wp_monatsblitz_tournament_players', $wpdb->queries, true))->toBeTrue();
    expect(in_array('DROP TABLE IF EXISTS wp_monatsblitz_games', $wpdb->queries, true))->toBeTrue();
    expect(in_array('DROP TABLE IF EXISTS wp_monatsblitz_modes', $wpdb->queries, true))->toBeTrue();
    expect($wpdb->queries)->toContain('SET FOREIGN_KEY_CHECKS=0');
    expect($wpdb->queries)->toContain('SET FOREIGN_KEY_CHECKS=1');
});

it('does not reopen tournament when user lacks capability', function () {
    global $wpdb;

    $_POST['monatsblitz_action'] = 'reopen_tournament';
    $_POST['monatsblitz_tournament_id'] = '42';
    $_POST['_wpnonce'] = 'nonce';
    $GLOBALS['mb_test_current_user_can'] = false;

    ob_start();
    Admin::render_page();
    ob_end_clean();

    expect($wpdb->last_update_table)->toBeNull();
});

it('shows security error when reopen nonce is invalid', function () {
    global $wpdb;

    $_POST['monatsblitz_action'] = 'reopen_tournament';
    $_POST['monatsblitz_tournament_id'] = '42';
    $_POST['_wpnonce'] = 'nonce';
    $GLOBALS['mb_test_nonce_valid'] = false;

    ob_start();
    Admin::render_page();
    $html = ob_get_clean();

    expect($html)->toContain('Security check failed');
    expect($wpdb->last_update_table)->toBeNull();
});

it('reopens tournament when admin action is valid', function () {
    global $wpdb;

    $_POST['monatsblitz_action'] = 'reopen_tournament';
    $_POST['monatsblitz_tournament_id'] = '42';
    $_POST['_wpnonce'] = 'nonce';
    $GLOBALS['mb_test_current_user_can'] = true;
    $GLOBALS['mb_test_nonce_valid'] = true;

    $wpdb->get_row_result = (object) [
        'id' => 42,
        'status' => 'finalized',
    ];

    ob_start();
    Admin::render_page();
    $html = ob_get_clean();

    expect($html)->toContain('Turnier #42');
    expect($wpdb->last_update_table)->toBe('wp_monatsblitz_tournaments');
    expect($wpdb->last_update_data)->toBe(['status' => 'open']);
    expect($wpdb->last_update_where)->toBe(['id' => 42]);
});



it('adds mode when submitted from settings page', function () {
    global $wpdb;

    $_POST['monatsblitz_add_mode'] = '1';
    $_POST['monatsblitz_new_mode_name'] = '10+0';
    $GLOBALS['mb_test_nonce_valid'] = true;
    $wpdb->get_row_result = null;
    $wpdb->insert_id = 99;

    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($html)->toContain('Modus <strong>10+0</strong> erfolgreich angelegt.');
});

it('deletes mode when delete action is submitted from settings page', function () {
    global $wpdb;

    $_POST['monatsblitz_delete_mode'] = '1';
    $_POST['monatsblitz_delete_mode_id'] = '5';
    $GLOBALS['mb_test_nonce_valid'] = true;

    ob_start();
    Admin::render_settings_page();
    $html = ob_get_clean();

    expect($html)->toContain('Modus wurde gelöscht.');
});

it('renders games detail with tournament filter and resolved player names', function () {
    global $wpdb;

    $_GET['table'] = 'games';
    $wpdb->get_results_queue = [
        [
            (object) ['id' => 10, 'year' => 2026, 'month' => 10, 'day' => 21, 'mode' => '5+0', 'status' => 'open'],
        ],
        [
            [
                'id' => 55,
                'tournament_id' => 10,
                'player1_id' => 1,
                'player1_name' => 'Mustermann, Max',
                'player2_id' => 2,
                'player2_name' => 'Erika, Musterfrau',
                'leg_type' => 1,
                'result' => '1:0',
            ],
        ],
    ];

    ob_start();
    Admin::render_page();
    $html = ob_get_clean();

    expect($html)->toContain('Detailansicht');
    expect($html)->toContain('Turnier filtern');
    expect($html)->toContain('2026-10-21 (5+0) [OFFEN]');
    expect($html)->toContain('Mustermann, Max');
    expect($html)->toContain('Erika, Musterfrau');
    expect($html)->toContain('1:0');
});
