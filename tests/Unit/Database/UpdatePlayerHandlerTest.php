<?php

declare(strict_types=1);

use Monatsblitz\Database\UpdatePlayerHandler;

it('fails when player id is invalid', function () {
    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 0 : null;
        }
        public function get_json_params() {
            return ['forename' => 'Max', 'surname' => 'Mustermann'];
        }
    };

    $result = (new UpdatePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('invalid_data')
        ->and($result->data['status'])->toBe(400);
});

it('fails when forename or surname is empty', function () {
    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 5 : null;
        }
        public function get_json_params() {
            return ['forename' => '   ', 'surname' => 'Mustermann'];
        }
    };

    $result = (new UpdatePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('invalid_data')
        ->and($result->data['status'])->toBe(400);
});

it('returns 404 when player does not exist', function () {
    global $wpdb;
    $wpdb->get_row_result = null;

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 99 : null;
        }
        public function get_json_params() {
            return ['forename' => 'Max', 'surname' => 'Mustermann'];
        }
    };

    $result = (new UpdatePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('not_found')
        ->and($result->data['status'])->toBe(404);
});

it('returns 409 when another player with same name and rufname exists', function () {
    global $wpdb;
    $wpdb->get_row_result = (object) ['id' => 5, 'forename' => 'Max', 'surname' => 'Alt', 'rufname' => ''];
    $wpdb->get_var_result = 12;

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 5 : null;
        }
        public function get_json_params() {
            return ['forename' => 'Max', 'surname' => 'Mustermann', 'rufname' => 'Mäx'];
        }
    };

    $result = (new UpdatePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('duplicate_player')
        ->and($result->data['status'])->toBe(409);
});

it('updates player successfully including rufname', function () {
    global $wpdb;
    $wpdb->get_row_result = (object) ['id' => 7, 'forename' => 'Max', 'surname' => 'Mustermann', 'rufname' => ''];
    $wpdb->get_var_result = null;
    $wpdb->update_result = 1;

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 7 : null;
        }
        public function get_json_params() {
            return [
                'forename' => ' Maximilian ',
                'surname'  => ' Mustermann ',
                'rufname'  => ' Max ',
            ];
        }
    };

    $result = (new UpdatePlayerHandler())->handle($request);

    expect($result)->toBeArray()
        ->and($result['success'])->toBeTrue()
        ->and($result['player_id'])->toBe(7)
        ->and($result['forename'])->toBe('Maximilian')
        ->and($result['surname'])->toBe('Mustermann')
        ->and($result['rufname'])->toBe('Max')
        ->and($wpdb->last_update_table)->toBe('wp_monatsblitz_players')
        ->and($wpdb->last_update_data)->toBe([
            'forename' => 'Maximilian',
            'surname'  => 'Mustermann',
            'rufname'  => 'Max',
        ])
        ->and($wpdb->last_update_where)->toBe(['id' => 7]);
});

it('returns 500 when database update fails', function () {
    global $wpdb;
    $wpdb->get_row_result = (object) ['id' => 7, 'forename' => 'Max', 'surname' => 'Mustermann', 'rufname' => ''];
    $wpdb->get_var_result = null;
    $wpdb->update_result = false;
    $wpdb->last_error = 'DB failure';

    $request = new class {
        public function get_param($key) {
            return $key === 'id' ? 7 : null;
        }
        public function get_json_params() {
            return ['forename' => 'Max', 'surname' => 'Neu'];
        }
    };

    $result = (new UpdatePlayerHandler())->handle($request);

    expect($result)->toBeInstanceOf(\WP_Error::class)
        ->and($result->code)->toBe('db_error')
        ->and($result->data['status'])->toBe(500);
});
