<?php
/**
 * House Rules - REST API Endpoints for AI Agents and Machine Consumers
 * Base URL: /house-rules/api/v1/...
 * Requires User API Key Authentication; strictly scoped to the user's workspace.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/BrandModel.php';
require_once __DIR__ . '/../includes/AuthModel.php';
require_once __DIR__ . '/../includes/WorkspaceModel.php';
require_once __DIR__ . '/../includes/PromptEngine.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-API-Key, X-Workspace-Id');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 1. Authenticate Request via User API key
$authUser = AuthModel::authenticateApi();

// 2. Resolve Workspace strictly from user's memberships (optional X-Workspace-Id or ?workspace_id=)
$requestedWsId = null;
if (!empty($_SERVER['HTTP_X_WORKSPACE_ID'])) {
    $requestedWsId = (int)$_SERVER['HTTP_X_WORKSPACE_ID'];
} elseif (!empty($_GET['workspace_id'])) {
    $requestedWsId = (int)$_GET['workspace_id'];
}

if ($requestedWsId !== null && !WorkspaceModel::getUserMembership($requestedWsId, (int)$authUser['id'])) {
    jsonResponse([
        'status' => 'error',
        'error' => 'Forbidden: You are not a member of the requested workspace.'
    ], 403);
}

$activeWorkspace = WorkspaceModel::resolveActiveWorkspace($authUser, $requestedWsId);
$workspaceId = (int)$activeWorkspace['id'];

// Parse request path
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$baseApiPath = BASE_PATH . '/api/v1';

$path = parse_url($requestUri, PHP_URL_PATH);
if (strpos($path, $baseApiPath) === 0) {
    $subPath = substr($path, strlen($baseApiPath));
} elseif (strpos($path, BASE_PATH . '/api') === 0) {
    $subPath = substr($path, strlen(BASE_PATH . '/api'));
} else {
    $subPath = $path;
}
$subPath = trim($subPath, '/');
$segments = $subPath !== '' ? explode('/', $subPath) : [];

try {
    // 1. GET /brands -> List all brands in active workspace
    if (empty($segments) || $segments[0] === 'brands') {
        $brands = BrandModel::getAll($workspaceId);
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
            'workspace' => [
                'id' => $workspaceId,
                'name' => $activeWorkspace['name'],
                'slug' => $activeWorkspace['slug']
            ],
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

        $brand = is_numeric($identifier)
            ? BrandModel::getById((int)$identifier, $workspaceId)
            : BrandModel::getByUuid($identifier, $workspaceId);

        if (!$brand) {
            jsonResponse(['status' => 'error', 'message' => "Brand '{$identifier}' not found in workspace"], 404);
        }

        $brandId = (int)$brand['id'];
        $action = $segments[2] ?? 'details';

        switch ($action) {
            case 'details':
                $dossier = BrandModel::getFullBrandDossier($brandId, $workspaceId);
                jsonResponse([
                    'status' => 'success',
                    'authenticated_as' => $authUser['email'],
                    'workspace_id' => $workspaceId,
                    'data' => $dossier
                ]);
                break;

            case 'context':
                $task = $_GET['task'] ?? 'full';
                $instructions = $_GET['instructions'] ?? '';
                $compiled = PromptEngine::buildPrompt($brandId, $task, ['user_task_instructions' => $instructions], $workspaceId);
                jsonResponse([
                    'status' => 'success',
                    'authenticated_as' => $authUser['email'],
                    'workspace_id' => $workspaceId,
                    'brand' => $brand['name'],
                    'task' => $task,
                    'context' => $compiled
                ]);
                break;

            case 'prompt':
                $task = $_GET['task'] ?? 'full';
                $format = $_GET['format'] ?? 'markdown';
                $instructions = $_GET['instructions'] ?? '';
                $compiled = PromptEngine::buildPrompt($brandId, $task, ['user_task_instructions' => $instructions], $workspaceId);

                if ($format === 'raw' || $format === 'text') {
                    header('Content-Type: text/plain; charset=utf-8');
                    echo $compiled['markdown'];
                    exit;
                }

                jsonResponse([
                    'status' => 'success',
                    'authenticated_as' => $authUser['email'],
                    'workspace_id' => $workspaceId,
                    'brand' => $brand['name'],
                    'task' => $task,
                    'prompt_markdown' => $compiled['markdown']
                ]);
                break;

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
                    'workspace_id' => $workspaceId,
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
