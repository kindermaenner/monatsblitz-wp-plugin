<?php

declare(strict_types=1);

namespace Monatsblitz\Database;

if (!defined('ABSPATH')) {
    exit;
}

class PlayerRequestHelper
{
    public static function extractPlayerId($request): int
    {
        if (is_array($request)) {
            return intval($request['id'] ?? $request['player_id'] ?? 0);
        }

        if (is_object($request)) {
            if (method_exists($request, 'get_param')) {
                $id = $request->get_param('id') ?? $request->get_param('player_id');
                if ($id !== null) {
                    return intval($id);
                }
            }
            if (method_exists($request, 'get_json_params')) {
                $params = $request->get_json_params();
                if (is_array($params)) {
                    return intval($params['id'] ?? $params['player_id'] ?? 0);
                }
            }
        }

        return 0;
    }
}
