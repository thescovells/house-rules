<?php
/**
 * Brandy - Model Context Protocol (MCP) Server Endpoint
 * Implements JSON-RPC 2.0 protocol for AI agent integration (Claude Desktop, Cursor, Antigravity)
 * Requires User API Key Authentication
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/BrandModel.php';
require_once __DIR__ . '/../includes/AuthModel.php';
require_once __DIR__ . '/../includes/PromptEngine.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Read JSON-RPC payload
$rawInput = file_get_contents('php://input');
$request = json_decode($rawInput, true);

if (!$request || !isset($request['method'])) {
    // If accessed via GET, render MCP Server Discovery Descriptor
    echo json_encode([
        'name' => 'brandy-mcp-server',
        'version' => APP_VERSION,
        'description' => 'Model Context Protocol (MCP) server for Brandy AI-First Brand Guidelines',
        'authentication' => 'Bearer token / X-API-Key header required (issued per Brandy user account)',
        'transport' => 'HTTP JSON-RPC',
        'endpoint' => BASE_PATH . '/api/mcp.php',
        'tools' => [
            'list_brands' => 'List all active brands in Brandy',
            'get_brand_context' => 'Fetch task-specific brand constraints, ToV, colors, and competitor red lines',
            'get_brand_assets' => 'Retrieve exact URLs for logos, colors, fonts, or templates',
            'get_compiled_prompt' => 'Get a pre-formatted system prompt ready for direct LLM injection'
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

$id = $request['id'] ?? null;
$method = $request['method'];
$params = $request['params'] ?? [];

function mcpSuccess($id, $result) {
    echo json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => $result
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function mcpError($id, int $code, string $message) {
    echo json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'error' => [
            'code' => $code,
            'message' => $message
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// Authenticate caller
$apiKey = null;
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
if (preg_match('/Bearer\s+(brandy_sk_[a-zA-Z0-9_]+)/i', $authHeader, $matches)) {
    $apiKey = $matches[1];
}
if (!$apiKey && !empty($_SERVER['HTTP_X_API_KEY'])) {
    $apiKey = trim($_SERVER['HTTP_X_API_KEY']);
}
if (!$apiKey && !empty($_GET['api_key'])) {
    $apiKey = trim($_GET['api_key']);
}
if (!$apiKey && !empty($params['api_key'])) {
    $apiKey = trim($params['api_key']);
}

// Allow initialize handshake to declare auth requirement, but protect tools execution
if ($method !== 'initialize') {
    if (!$apiKey) {
        mcpError($id, -32001, "Unauthorized: Missing API key. Pass 'Authorization: Bearer <brandy_sk_...>' header or X-API-Key header.");
    }

    $user = AuthModel::getUserByApiKey($apiKey);
    if (!$user) {
        mcpError($id, -32001, "Unauthorized: Invalid or revoked API key.");
    }
}

switch ($method) {
    case 'initialize':
        mcpSuccess($id, [
            'protocolVersion' => '2024-11-05',
            'serverInfo' => [
                'name' => 'brandy-guidelines',
                'version' => APP_VERSION
            ],
            'capabilities' => [
                'tools' => (object)[],
                'resources' => (object)[]
            ]
        ]);
        break;

    case 'tools/list':
        mcpSuccess($id, [
            'tools' => [
                [
                    'name' => 'list_brands',
                    'description' => 'List all brand profiles available in the Brandy system.',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => (object)[]
                    ]
                ],
                [
                    'name' => 'get_brand_context',
                    'description' => 'Retrieve structured brand guidelines, Tone of Voice (ToV), anti-brand competitor red lines, color pairings, and typography rules for a specific task.',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'brand_identifier' => [
                                'type' => 'string',
                                'description' => 'Brand UUID, numeric ID, or exact name (e.g. "Aether Systems")'
                            ],
                            'task' => [
                                'type' => 'string',
                                'enum' => ['copywriting', 'ui_design', 'image_gen', 'strategy', 'full'],
                                'description' => 'The task the agent is performing to tailor the guidelines'
                            ],
                            'task_instructions' => [
                                'type' => 'string',
                                'description' => 'Optional specific instructions for this generation task'
                            ]
                        ],
                        'required' => ['brand_identifier']
                    ]
                ],
                [
                    'name' => 'get_brand_assets',
                    'description' => 'Query exact logos, SVG vectors, typography font links, or design templates for a brand.',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'brand_identifier' => ['type' => 'string'],
                            'asset_type' => [
                                'type' => 'string',
                                'enum' => ['all', 'logo', 'color', 'typography', 'distinctive_asset', 'icon', 'template']
                            ]
                        ],
                        'required' => ['brand_identifier']
                    ]
                ]
            ]
        ]);
        break;

    case 'tools/call':
        $toolName = $params['name'] ?? '';
        $arguments = $params['arguments'] ?? [];

        if ($toolName === 'list_brands') {
            $brands = BrandModel::getAll();
            $brandSummary = array_map(function($b) {
                return [
                    'id' => $b['id'],
                    'uuid' => $b['uuid'],
                    'name' => $b['name'],
                    'tagline' => $b['tagline'],
                    'type' => $b['type']
                ];
            }, $brands);

            mcpSuccess($id, [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => json_encode($brandSummary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                    ]
                ]
            ]);
        }

        if ($toolName === 'get_brand_context') {
            $ident = $arguments['brand_identifier'] ?? '';
            $brand = is_numeric($ident) ? BrandModel::getById((int)$ident) : BrandModel::getByUuid($ident);
            if (!$brand) {
                // Try searching by name
                $all = BrandModel::getAll();
                foreach ($all as $b) {
                    if (strcasecmp($b['name'], $ident) === 0) {
                        $brand = $b;
                        break;
                    }
                }
            }

            if (!$brand) {
                mcpError($id, -32602, "Brand '{$ident}' not found");
            }

            $task = $arguments['task'] ?? 'full';
            $instructions = $arguments['task_instructions'] ?? '';
            $compiled = PromptEngine::buildPrompt((int)$brand['id'], $task, ['user_task_instructions' => $instructions]);

            mcpSuccess($id, [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => $compiled['markdown']
                    ]
                ]
            ]);
        }

        if ($toolName === 'get_brand_assets') {
            $ident = $arguments['brand_identifier'] ?? '';
            $brand = is_numeric($ident) ? BrandModel::getById((int)$ident) : BrandModel::getByUuid($ident);
            if (!$brand) {
                mcpError($id, -32602, "Brand '{$ident}' not found");
            }

            $type = $arguments['asset_type'] ?? 'all';
            $brandId = (int)$brand['id'];
            $assets = [];

            if ($type === 'all' || $type === 'logo') {
                $assets['logos'] = BrandModel::getLogos($brandId);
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

            mcpSuccess($id, [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => json_encode($assets, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                    ]
                ]
            ]);
        }

        mcpError($id, -32601, "Tool '{$toolName}' not found");
        break;

    default:
        mcpError($id, -32601, "Method '{$method}' not recognized");
}
