<?php
/**
 * Brandy - REST API Endpoints for AI Agents and Machine Consumers
 * Base URL: /brandy/api/v1/...
 * Requires User API Key Authentication
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/BrandModel.php';
require_once __DIR__ . '/../includes/AuthModel.php';
require_once __DIR__ . '/../includes/PromptEngine.php';

// Set standard CORS & API headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-API-Key');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 1. Authenticate Request via User API key
$authUser = AuthModel::authenticateApi();

// Parse request path
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$baseApiPath = '/brandy/api/v1';

// Normalize path relative to /brandy/api/v1
$path = parse_url($requestUri, PHP_URL_PATH);
if (strpos($path, $baseApiPath) === 0) {
    $subPath = substr($path, strlen($baseApiPath));
} elseif (strpos($path, '/brandy/api') === 0) {
    $subPath = substr($path, strlen('/brandy/api'));
} else {
    $subPath = $path;
}
$subPath = trim($subPath, '/');
$segments = $subPath !== '' ? explode('/', $subPath) : [];

// Routing
try {
    // 1. GET /brands -> List all brands
    if (empty($segments) || $segments[0] === 'brands') {
        $brands = BrandModel::getAll();
        $list = array_map(function($b) {
            return [
                'id' => (int)$b['id'],
                'uuid' => $b['uuid'],
                'name' => $b['name'],
                'type' => $b['type'],
                'tagline' => $b['tagline'],
                'api_url' => BASE_PATH . '/api/v1/brand/' . $b['uuid'],
                'context_url' => BASE_PATH . '/api/v1/brand/' . $b['uuid'] . '/context',
                'prompt_url' => BASE_PATH . '/api/v1/brand/' . $b['uuid'] . '/prompt'
            ];
        }, $brands);

        jsonResponse([
            'status' => 'success',
            'authenticated_as' => $authUser['email'],
            'count' => count($list),
            'brands' => $list
        ]);
    }

    // 2. /brand/{identifier}/...
    if ($segments[0] === 'brand') {
        $identifier = $segments[1] ?? null;
        if (!$identifier) {
            jsonResponse(['status' => 'error', 'message' => 'Missing brand UUID or ID'], 400);
        }

        // Find brand by UUID or integer ID
        $brand = is_numeric($identifier) ? BrandModel::getById((int)$identifier) : BrandModel::getByUuid($identifier);
        if (!$brand) {
            jsonResponse(['status' => 'error', 'message' => "Brand '{$identifier}' not found"], 404);
        }

        $brandId = (int)$brand['id'];
        $action = $segments[2] ?? 'details';

        switch ($action) {
            // GET /brand/{uuid} -> Full brand dossier
            case 'details':
                $dossier = BrandModel::getFullBrandDossier($brandId);
                jsonResponse([
                    'status' => 'success',
                    'authenticated_as' => $authUser['email'],
                    'data' => $dossier
                ]);
                break;

            // GET /brand/{uuid}/context?task=copywriting|ui_design|image_gen|strategy
            case 'context':
                $task = $_GET['task'] ?? 'full';
                $instructions = $_GET['instructions'] ?? '';
                $compiled = PromptEngine::buildPrompt($brandId, $task, ['user_task_instructions' => $instructions]);
                jsonResponse([
                    'status' => 'success',
                    'authenticated_as' => $authUser['email'],
                    'brand' => $brand['name'],
                    'task' => $task,
                    'context' => $compiled
                ]);
                break;

            // GET /brand/{uuid}/prompt?task=ui_design&format=markdown|raw
            case 'prompt':
                $task = $_GET['task'] ?? 'full';
                $format = $_GET['format'] ?? 'markdown';
                $instructions = $_GET['instructions'] ?? '';
                $compiled = PromptEngine::buildPrompt($brandId, $task, ['user_task_instructions' => $instructions]);

                if ($format === 'raw' || $format === 'text') {
                    header('Content-Type: text/plain; charset=utf-8');
                    echo $compiled['markdown'];
                    exit;
                }

                jsonResponse([
                    'status' => 'success',
                    'authenticated_as' => $authUser['email'],
                    'brand' => $brand['name'],
                    'task' => $task,
                    'prompt_markdown' => $compiled['markdown']
                ]);
                break;

            // GET /brand/{uuid}/assets?type=logo|color|typography|distinctive_asset|icon|template
            case 'assets':
                $type = $_GET['type'] ?? 'all';
                $assets = [];

                if ($type === 'all' || $type === 'logo') {
                    $orientation = $_GET['orientation'] ?? null;
                    $mode = $_GET['mode'] ?? null;
                    $logos = BrandModel::getLogos($brandId);
                    if ($orientation) {
                        $logos = array_filter($logos, fn($l) => $l['orientation'] === $orientation);
                    }
                    if ($mode) {
                        $logos = array_filter($logos, fn($l) => $l['mode'] === $mode || $l['mode'] === 'any');
                    }
                    $assets['logos'] = array_values($logos);
                }

                if ($type === 'all' || $type === 'color') {
                    $assets['colors'] = BrandModel::getColors($brandId);
                    $assets['pairings'] = BrandModel::getColorPairings($brandId);
                }

                if ($type === 'all' || $type === 'typography') {
                    $assets['typography'] = BrandModel::getTypography($brandId);
                }

                if ($type === 'all' || $type === 'distinctive_asset') {
                    $assets['distinctive_assets'] = BrandModel::getDistinctiveAssets($brandId);
                }

                if ($type === 'all' || $type === 'icon') {
                    $assets['icon_sets'] = BrandModel::getIconSets($brandId);
                }

                if ($type === 'all' || $type === 'template') {
                    $assets['templates'] = BrandModel::getTemplates($brandId);
                }

                jsonResponse([
                    'status' => 'success',
                    'authenticated_as' => $authUser['email'],
                    'brand' => $brand['name'],
                    'assets' => $assets
                ]);
                break;

            default:
                jsonResponse(['status' => 'error', 'message' => "Unknown action '{$action}'"], 404);
        }
    }

    jsonResponse(['status' => 'error', 'message' => 'Endpoint not found'], 404);

} catch (Exception $e) {
    jsonResponse([
        'status' => 'error',
        'message' => $e->getMessage()
    ], 500);
}
