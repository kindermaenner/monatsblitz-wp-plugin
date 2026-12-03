<?php

declare(strict_types=1);

use Monatsblitz\Database\DeletePlayerHandler;

it('fails when player id is invalid', function () {
    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 0 : null;
        }
    };

    $result = (new DeletePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('invalid_data')
        ->and($result->data['status'])->toBe(400);
});

it('returns 404 when player does not exist', function () {
    global $wpdb;
    $wpdb->get_row_result = null;

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 42 : null;
        }
    };

    $result = (new DeletePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('not_found')
        ->and($result->data['status'])->toBe(404);
});

it('returns 409 when player is referenced in tournaments', function () {
    global $wpdb;
    $wpdb->get_row_result = (object) ['id' => 10];
    $wpdb->get_var_queue = [2, 0, 0];

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 10 : null;
        }
    };

    $result = (new DeletePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('player_referenced')
        ->and($result->data['status'])->toBe(409)
        ->and($result->data['references'])->toBe([
            'tournaments' => 2,
            'games'       => 0,
            'results'     => 0,
        ])
        ->and($wpdb->last_delete_table)->toBeNull();
});

it('returns 409 when player is referenced in games', function () {
    global $wpdb;
    $wpdb->get_row_result = (object) ['id' => 10];
    $wpdb->get_var_queue = [0, 3, 0];

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 10 : null;
        }
    };

    $result = (new DeletePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('player_referenced')
        ->and($result->data['status'])->toBe(409)
        ->and($wpdb->last_delete_table)->toBeNull();
});

it('returns 409 when player is referenced in results', function () {
    global $wpdb;
    $wpdb->get_row_result = (object) ['id' => 10];
    $wpdb->get_var_queue = [0, 0, 1];

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 10 : null;
        }
    };

    $result = (new DeletePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('player_referenced')
        ->and($result->data['status'])->toBe(409)
        ->and($wpdb->last_delete_table)->toBeNull();
});

it('deletes unreferenced player successfully', function () {
    global $wpdb;
    $wpdb->get_row_result = (object) ['id' => 10];
    $wpdb->get_var_queue = [0, 0, 0];
    $wpdb->delete_result = 1;

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 10 : null;
        }
    };

    $result = (new DeletePlayerHandler())->handle($request);

    expect($result)->toBeArray()
        ->and($result['success'])->toBeTrue()
        ->and($result['player_id'])->toBe(10)
        ->and($result['deleted'])->toBeTrue()
        ->and($wpdb->last_delete_table)->toBe('wp_monatsblitz_players')
        ->and($wpdb->last_delete_where)->toBe(['id' => 10]);
});

it('returns 500 when database delete fails', function () {
    global $wpdb;
    $wpdb->get_row_result = (object) ['id' => 10];
    $wpdb->get_var_queue = [0, 0, 0];
    $wpdb->delete_result = false;
    $wpdb->last_error = 'Delete error';

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 10 : null;
        }
    };

    $result = (new DeletePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('db_error')
        ->and($result->data['status'])->toBe(500);
});
