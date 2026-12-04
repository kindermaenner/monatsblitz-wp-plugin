<?php

declare(strict_types=1);

use Monatsblitz\Database\CreateGameHandler;

it('fails when game data is missing', function () {
    $request = new class {
        public function get_json_params() {
            return [];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result)->toBeInstanceOf(WP_Error::class);
});

it('creates game with default leg_type', function () {
    global $wpdb;

    $wpdb->get_var_result = 1;
    $wpdb->insert_id = 12;

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'result' => '1:0'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result['success'])->toBeTrue();
    expect($wpdb->last_insert_data['leg_type'])->toBe(1);
});

it('creates game with explicit leg_type', function () {
    global $wpdb;

    $wpdb->get_var_result = 1;
    $wpdb->insert_id = 13;

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'leg_type' => 2,
                'result' => '0:1'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result['success'])->toBeTrue();
    expect($wpdb->last_insert_data['leg_type'])->toBe(2);
});

it('normalizes player order and inverts result when player ids are swapped', function () {
    global $wpdb;

    $wpdb->get_var_result = 1;
    $wpdb->insert_id = 14;

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 8,
                'player2_id' => 1,
                'result' => '1:0'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result['success'])->toBeTrue();
    expect($wpdb->last_insert_data['player1_id'])->toBe(1);
    expect($wpdb->last_insert_data['player2_id'])->toBe(8);
    expect($wpdb->last_insert_data['result'])->toBe('0:1');
});

it('creates batch games from a games array', function () {
    global $wpdb;

    $wpdb->get_var_queue = [1, 1, 1, 1, 1, 1];
    $wpdb->insert_id = 200;

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 3,
                'games' => [
                    ['player1_id' => 1, 'player2_id' => 8, 'result' => '1:0', 'leg_type' => 1],
                    ['player1_id' => 1, 'player2_id' => 8, 'result' => '0:1', 'leg_type' => 2],
                ],
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result['success'])->toBeTrue();
    expect($result['count'])->toBe(2);
    expect($result['items'])->toHaveCount(2);
    expect($result['items'][0]['game_id'])->toBe(200);
});

it('rejects invalid games batch payloads', function () {
    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 3,
                'games' => 'not-an-array',
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result)->toBeInstanceOf(WP_Error::class);
});

it('fails when leg_type is invalid', function () {
    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'leg_type' => 0,
                'result' => '1:0'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result)->toBeInstanceOf(WP_Error::class);
});

it('fails when tournament does not exist for game', function () {
    global $wpdb;

    $wpdb->get_var_result = null;

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'result' => '1:0'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result)->toBeInstanceOf(WP_Error::class);
});

it('updates existing game when game_id is provided', function () {
    global $wpdb;

    $wpdb->get_var_queue = [99, 1, null];

    $request = new class {
        public function get_json_params() {
            return [
                'game_id' => 99,
                'tournament_id' => 9,
                'player1_id' => 8,
                'player2_id' => 1,
                'leg_type' => 2,
                'result' => '1:0'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result['success'])->toBeTrue();
    expect($result['game_id'])->toBe(99);
    expect($result['message'])->toBe('Spiel aktualisiert');
    expect($wpdb->last_update_where['id'])->toBe(99);
    expect($wpdb->last_update_data['player1_id'])->toBe(1);
    expect($wpdb->last_update_data['player2_id'])->toBe(8);
    expect($wpdb->last_update_data['result'])->toBe('0:1');
});

it('fails to create game when tournament is finalized', function () {
    global $wpdb;

    $wpdb->get_var_result = 'finalized';

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'result' => '1:0'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result)->toBeInstanceOf(WP_Error::class);
    expect($result->get_error_code())->toBe('tournament_finalized');
    expect($result->get_error_data()['status'])->toBe(403);
});

it('fails to update game when tournament is finalized', function () {
    global $wpdb;

    $wpdb->get_var_queue = [99, 'finalized'];

    $request = new class {
        public function get_json_params() {
            return [
                'game_id' => 99,
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'leg_type' => 1,
                'result' => '1:0'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result)->toBeInstanceOf(WP_Error::class);
    expect($result->get_error_code())->toBe('tournament_finalized');
    expect($result->get_error_data()['status'])->toBe(403);
});

it('automatically updates existing game without game_id if pairing already exists', function () {
    global $wpdb;

    $wpdb->get_var_queue = ['open', 77, 'open', null];
    $wpdb->get_row_result = (object)['id' => 77];

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'leg_type' => 1,
                'result' => '0:1'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result['success'])->toBeTrue();
    expect($result['game_id'])->toBe(77);
    expect($result['message'])->toBe('Spiel aktualisiert');
    expect($wpdb->last_update_data['result'])->toBe('0:1');
    expect($wpdb->last_update_where['id'])->toBe(77);
});
it('handles unplayed draw =:= and maps = to =:=', function () {
    global $wpdb;

    $wpdb->get_var_result = 1;
    $wpdb->insert_id = 15;

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'result' => '=:='
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result['success'])->toBeTrue();
    expect($wpdb->last_insert_data['result'])->toBe('=:=' );
});

it('maps shorthand = result to =:=', function () {
    global $wpdb;

    $wpdb->get_var_result = 'open';
    $wpdb->insert_id = 16;

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'result' => '=',
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result['success'])->toBeTrue()
        ->and($wpdb->last_insert_data['result'])->toBe('=:=');
});

it('handles mixed batch with existing pairing update and new game insert without duplicates', function () {
    global $wpdb;

    $wpdb->get_var_queue = [
        // Game 1: tournament status 'open', update check -> game 77 exists, tournament 'open', no duplicate
        'open', 77, 'open', null,
        // Game 2: tournament status 'open', no existing game -> inserts game 78
        'open',
    ];
    $wpdb->get_row_queue = [
        (object) ['id' => 77],
        null,
    ];
    $wpdb->insert_id = 78;

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'games' => [
                    ['player1_id' => 1, 'player2_id' => 2, 'leg_type' => 1, 'result' => '0:1'],
                    ['player1_id' => 1, 'player2_id' => 3, 'leg_type' => 1, 'result' => '1:0'],
                ],
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result['success'])->toBeTrue()
        ->and($result['count'])->toBe(2)
        ->and($result['items'][0]['game_id'])->toBe(77)
        ->and($result['items'][0]['message'])->toBe('Spiel aktualisiert')
        ->and($result['items'][1]['game_id'])->toBe(78)
        ->and($wpdb->last_update_where['id'])->toBe(77)
        ->and($wpdb->last_update_data['result'])->toBe('0:1')
        ->and($wpdb->last_insert_data['player1_id'])->toBe(1)
        ->and($wpdb->last_insert_data['player2_id'])->toBe(3)
        ->and($wpdb->last_insert_data['result'])->toBe('1:0');
});

it('fails with db_error when insert produces no insert_id', function () {
    global $wpdb;

    $wpdb->get_var_result = 1;
    $wpdb->insert_id = 0;
    $wpdb->last_error = 'Insert error';

    $request = new class {
        public function get_json_params() {
            return [
                'tournament_id' => 9,
                'player1_id' => 1,
                'player2_id' => 2,
                'result' => '1:0'
            ];
        }
    };

    $handler = new CreateGameHandler();
    $result  = $handler->handle($request);

    expect($result)->toBeInstanceOf(WP_Error::class);
    expect($result->get_error_code())->toBe('db_error');
    expect($result->get_error_data()['status'])->toBe(500);
});
