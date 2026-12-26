<?php
declare(strict_types=1);

/**
 * Generates /var/www/cpancloud-images/eggs/catalog.json and Pterodactyl PTDL_v2 JSON files
 * for all CPanCloud standardized Pods & Game Host eggs.
 */

$baseDir = dirname(__DIR__);
$podsDir = $baseDir . '/eggs/pods';
$gamesDir = $baseDir . '/eggs/games';
@mkdir($podsDir, 0755, true);
@mkdir($gamesDir, 0755, true);

/**
 * Standard 4 universal variables shared by every language/framework Pod egg (ZERO Git variables!).
 */
function universalPodVariables(string $defaultStart = 'auto', string $startHint = 'auto, npm run start, node dist/main.js, etc.'): array
{
    return [
        [
            'name' => 'Start Command',
            'description' => "Command used to launch your application. Use 'auto' to auto-detect entrypoint, or specify any custom command (e.g. {$startHint}).",
            'env_variable' => 'START_CMD',
            'default_value' => $defaultStart,
            'user_viewable' => true,
            'user_editable' => true,
            'rules' => 'required|string|max:500',
        ],
        [
            'name' => 'Build Command',
            'description' => 'Optional build command executed before starting (e.g. npm run build, cargo build --release). Leave empty to skip.',
            'env_variable' => 'BUILD_CMD',
            'default_value' => '',
            'user_viewable' => true,
            'user_editable' => true,
            'rules' => 'nullable|string|max:500',
        ],
        [
            'name' => 'Install Command',
            'description' => "Dependency install step: 'auto' (smart lockfile-cached auto-detect), 'skip', or a custom command.",
            'env_variable' => 'INSTALL_CMD',
            'default_value' => 'auto',
            'user_viewable' => true,
            'user_editable' => true,
            'rules' => 'nullable|string|max:500',
        ],
        [
            'name' => 'Working Subdirectory',
            'description' => "Project root relative to /home/container (use '.' for root, or e.g. 'apps/api' for monorepos).",
            'env_variable' => 'ROOT_DIR',
            'default_value' => '.',
            'user_viewable' => true,
            'user_editable' => true,
            'rules' => 'required|string|max:120',
        ],
    ];
}

/**
 * Dual-Mode Universal Startup:
 * - On ghcr.io/cpancloud/pods-* images: immediately execs /usr/local/bin/cpancloud-run
 * - On fallback upstream images (before GHCR push): runs a clean compact universal fallback supporting .env, ROOT_DIR, INSTALL_CMD, BUILD_CMD, and START_CMD!
 */
function universalPodStartup(string $runtimeHint, string $fallbackAutoExec): string
{
    return 'bash -lc \'if [ -x /usr/local/bin/cpancloud-run ]; then CPANCLOUD_RUNTIME=' . $runtimeHint . ' exec /usr/local/bin/cpancloud-run; fi; '
        . 'export PORT="${SERVER_PORT:-3000}" HOST="${HOST:-0.0.0.0}" NODE_ENV="${NODE_ENV:-production}"; '
        . 'WD="/home/container"; RR="${ROOT_DIR:-.}"; RR="${RR#/}"; '
        . 'if [ -n "$RR" ] && [ "$RR" != "." ] && [[ "$RR" != *".."* ]] && [ -d "$WD/$RR" ]; then WD="$WD/$RR"; fi; '
        . 'cd "$WD" || exit 1; '
        . 'if [ -f /home/container/.env ]; then set -a; while IFS= read -r l || [ -n "$l" ]; do l="${l%$\'\\r\'}"; [[ -z "$l" || "$l" =~ ^[[:space:]]*# ]] && continue; [[ "$l" =~ ^(PATH|HOME|LD_PRELOAD|LD_LIBRARY_PATH|BASH_ENV|ENV|IFS|SERVER_PORT)= ]] && continue; [[ "$l" =~ ^[A-Za-z_][A-Za-z0-9_]*= ]] && export "${l%%=*}=${l#*=}"; done < /home/container/.env; set +a; fi; '
        . 'if [ -n "${INSTALL_CMD:-}" ] && [ "${INSTALL_CMD,,}" != "skip" ] && [ "${INSTALL_CMD,,}" != "none" ] && [ "${INSTALL_CMD,,}" != "auto" ]; then bash -lc "$INSTALL_CMD"; '
        . 'elif [ "${INSTALL_CMD:-auto}" = "auto" ]; then '
        . 'if [ -f package.json ] && [ ! -d node_modules ]; then (command -v bun >/dev/null && [ -f bun.lockb ] && bun install) || (command -v pnpm >/dev/null && [ -f pnpm-lock.yaml ] && pnpm install) || (command -v yarn >/dev/null && [ -f yarn.lock ] && yarn install) || (command -v npm >/dev/null && npm install --no-audit --no-fund); fi; '
        . 'if [ -f requirements.txt ] && [ ! -d .local ] && command -v pip >/dev/null; then pip install --no-cache-dir --prefix .local -r requirements.txt; fi; '
        . 'fi; '
        . 'if [ -n "${BUILD_CMD:-}" ]; then bash -lc "$BUILD_CMD"; fi; '
        . 'if [ -n "${START_CMD:-}" ] && [ "${START_CMD,,}" != "auto" ]; then exec bash -lc "$START_CMD"; fi; '
        . $fallbackAutoExec . '\'';
}

$noopPodInstallScript = "#!/bin/bash\nmkdir -p /mnt/server\necho '[CPanCloud] Runtime environment ready. Deploy code via GitHub Integration, File Manager, or SFTP.'\n";

$standardPodConfig = [
    'files' => '{}',
    'startup' => '{"done":"listening"}',
    'logs' => '{}',
    'stop' => '^C',
];

$mcConfig = [
    'files' => json_encode([
        'server.properties' => [
            'parser' => 'properties',
            'find' => [
                'server-ip' => '0.0.0.0',
                'server-port' => '{{server.build.default.port}}',
                'query.port' => '{{server.build.default.port}}',
            ],
        ],
    ], JSON_UNESCAPED_SLASHES),
    'startup' => '{"done":")! For help, type "}',
    'logs' => '{}',
    'stop' => 'stop',
];

$proxyMcConfig = [
    'files' => '{}',
    'startup' => '{"done":"Listening on "}',
    'logs' => '{}',
    'stop' => 'end',
];

$javaGhcrImages = [
    'Java 25' => 'ghcr.io/cpancloud/games-java:25',
    'Java 22' => 'ghcr.io/cpancloud/games-java:22',
    'Java 21 (LTS)' => 'ghcr.io/cpancloud/games-java:21',
    'Java 17 (LTS)' => 'ghcr.io/cpancloud/games-java:17',
    'Java 16' => 'ghcr.io/cpancloud/games-java:16',
    'Java 11 (LTS)' => 'ghcr.io/cpancloud/games-java:11',
    'Java 8' => 'ghcr.io/cpancloud/games-java:8',
];

$javaFallbackImages = [
    'Java 25' => 'ghcr.io/pterodactyl/yolks:java_25',
    'Java 22' => 'ghcr.io/pterodactyl/yolks:java_22',
    'Java 21 (LTS)' => 'ghcr.io/pterodactyl/yolks:java_21',
    'Java 17 (LTS)' => 'ghcr.io/pterodactyl/yolks:java_17',
    'Java 16' => 'ghcr.io/pterodactyl/yolks:java_16',
    'Java 11 (LTS)' => 'ghcr.io/pterodactyl/yolks:java_11',
    'Java 8' => 'ghcr.io/pterodactyl/yolks:java_8',
];

$catalog = [
    'version' => '1.0.0',
    'registry' => 'ghcr.io/cpancloud',
    'author' => 'support@cpancloud.com',
    'nests' => [
        // ═══════════════════════════════════════════════════════════════════
        // NEST: Apps Pods (Pure Runtimes + Clean 1-Click Apps)
        // ═══════════════════════════════════════════════════════════════════
        [
            'name' => 'Apps Pods',
            'legacy_names' => ['Apps Pods'],
            'description' => 'CPanCloud pure application runtimes and self-hosted services (zero Git clutter; managed by Control Center GitHub Integration).',
            'service_type' => 'pods',
            'eggs' => [
                [
                    'slug' => 'pods-nodejs',
                    'name' => 'Node.js',
                    'legacy_names' => ['node.js generic', 'Node.js Generic', 'Nodejs'],
                    'description' => 'Universal Node.js runtime supporting Express, Next.js, NestJS, Nuxt, Discord/Telegram bots, TypeScript, npm, pnpm, and yarn.',
                    'docker_images' => [
                        'Node.js 24' => 'ghcr.io/cpancloud/pods-nodejs:24',
                        'Node.js 22 (LTS)' => 'ghcr.io/cpancloud/pods-nodejs:22',
                        'Node.js 20 (LTS)' => 'ghcr.io/cpancloud/pods-nodejs:20',
                        'Node.js 18' => 'ghcr.io/cpancloud/pods-nodejs:18',
                    ],
                    'fallback_images' => [
                        'Node.js 24' => 'ghcr.io/pterodactyl/yolks:nodejs_24',
                        'Node.js 22 (LTS)' => 'ghcr.io/pterodactyl/yolks:nodejs_22',
                        'Node.js 20 (LTS)' => 'ghcr.io/pterodactyl/yolks:nodejs_20_debian',
                        'Node.js 18' => 'ghcr.io/pterodactyl/yolks:nodejs_18_debian',
                    ],
                    'startup' => universalPodStartup(
                        'nodejs',
                        'if [ -f package.json ] && node -e "const p=require(\'./package.json\');process.exit(p.scripts&&p.scripts.start?0:1)" 2>/dev/null; then exec npm run start; fi; for f in dist/main.js dist/index.js server.js index.js app.js main.js; do [ -f "$f" ] && exec node "$f"; done; echo "[CPanCloud] Upload or deploy your Node.js project, then set START_CMD if needed."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'npm run start, npx next start -p $PORT, node dist/main.js'),
                ],
                [
                    'slug' => 'pods-bun',
                    'name' => 'Bun',
                    'legacy_names' => ['Bun', 'bun'],
                    'description' => 'High-speed Bun JavaScript/TypeScript runtime for Elysia, Hono, Next.js, and bots.',
                    'docker_images' => [
                        'Bun 1 (Latest)' => 'ghcr.io/cpancloud/pods-bun:1',
                        'Bun Canary' => 'ghcr.io/cpancloud/pods-bun:canary',
                    ],
                    'fallback_images' => [
                        'Bun 1 (Latest)' => 'ghcr.io/pterodactyl/yolks:bun_latest',
                        'Bun Canary' => 'ghcr.io/pterodactyl/yolks:bun_canary',
                    ],
                    'startup' => universalPodStartup(
                        'bun',
                        'if [ -f package.json ] && grep -q "\"start\"" package.json; then exec bun run start; fi; for f in src/index.ts index.ts index.js server.ts server.js; do [ -f "$f" ] && exec bun run "$f"; done; echo "[CPanCloud] Upload or deploy your Bun project."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'bun run start, bun run src/index.ts'),
                ],
                [
                    'slug' => 'pods-python',
                    'name' => 'Python',
                    'legacy_names' => ['python generic', 'Python Generic', 'Python'],
                    'description' => 'Universal Python runtime supporting FastAPI (Uvicorn), Django (Gunicorn), Flask, AI workers, and bots with pip/uv/poetry.',
                    'docker_images' => [
                        'Python 3.13' => 'ghcr.io/cpancloud/pods-python:3.13',
                        'Python 3.12 (LTS)' => 'ghcr.io/cpancloud/pods-python:3.12',
                        'Python 3.11' => 'ghcr.io/cpancloud/pods-python:3.11',
                        'Python 3.10' => 'ghcr.io/cpancloud/pods-python:3.10',
                    ],
                    'fallback_images' => [
                        'Python 3.13' => 'ghcr.io/pterodactyl/yolks:python_3.13',
                        'Python 3.12 (LTS)' => 'ghcr.io/pterodactyl/yolks:python_3.12',
                        'Python 3.11' => 'ghcr.io/pterodactyl/yolks:python_3.11_debian',
                        'Python 3.10' => 'ghcr.io/pterodactyl/yolks:python_3.10_debian',
                    ],
                    'startup' => universalPodStartup(
                        'python',
                        'for f in app.py main.py server.py bot.py manage.py; do if [ -f "$f" ]; then [ "$f" = "manage.py" ] && exec python3 manage.py runserver 0.0.0.0:$PORT || exec python3 "$f"; fi; done; echo "[CPanCloud] Upload or deploy your Python project, or set START_CMD (e.g. uvicorn main:app --host 0.0.0.0 --port $PORT)."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'uvicorn main:app --host 0.0.0.0 --port $PORT, gunicorn app:app, python3 app.py'),
                ],
                [
                    'slug' => 'pods-golang',
                    'name' => 'Go',
                    'legacy_names' => ['golang generic', 'Golang Generic', 'Go'],
                    'description' => 'Universal Go runtime for Fiber, Gin, Echo, gRPC APIs, and standalone Go binaries.',
                    'docker_images' => [
                        'Go 1.24' => 'ghcr.io/cpancloud/pods-golang:1.24',
                        'Go 1.23' => 'ghcr.io/cpancloud/pods-golang:1.23',
                        'Go 1.22' => 'ghcr.io/cpancloud/pods-golang:1.22',
                    ],
                    'fallback_images' => [
                        'Go 1.24' => 'ghcr.io/pterodactyl/yolks:debian_bookworm',
                    ],
                    'startup' => universalPodStartup(
                        'golang',
                        'if [ -x ./app ]; then exec ./app; fi; if [ -f go.mod ] && command -v go >/dev/null; then go build -o .cpancloud/app . && exec ./.cpancloud/app; fi; echo "[CPanCloud] Set START_CMD or upload your Go project/binary."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', './app, go run .'),
                ],
                [
                    'slug' => 'pods-rust',
                    'name' => 'Rust (Cargo)',
                    'legacy_names' => ['rust generic', 'Rust Generic', 'Rust (Cargo)'],
                    'description' => 'Universal Rust runtime supporting Axum, Actix-web, Rocket, and Cargo workspaces.',
                    'docker_images' => [
                        'Rust 1.85 (Stable)' => 'ghcr.io/cpancloud/pods-rust:1.85',
                    ],
                    'fallback_images' => [
                        'Rust 1.85 (Stable)' => 'ghcr.io/pterodactyl/yolks:rust_latest',
                    ],
                    'startup' => universalPodStartup(
                        'rust',
                        'if [ -f Cargo.toml ] && command -v cargo >/dev/null; then exec cargo run --release; fi; echo "[CPanCloud] Upload or deploy your Rust Cargo project."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'cargo run --release, ./target/release/app'),
                ],
                [
                    'slug' => 'pods-php',
                    'name' => 'PHP',
                    'legacy_names' => ['PHP', 'PHP Generic'],
                    'description' => 'Universal PHP + Composer runtime for Laravel, Symfony, Slim, APIs, and CLI workers.',
                    'docker_images' => [
                        'PHP 8.4' => 'ghcr.io/cpancloud/pods-php:8.4',
                        'PHP 8.3 (LTS)' => 'ghcr.io/cpancloud/pods-php:8.3',
                        'PHP 8.2' => 'ghcr.io/cpancloud/pods-php:8.2',
                    ],
                    'fallback_images' => [
                        'PHP 8.3 (LTS)' => 'ghcr.io/pterodactyl/yolks:debian_bookworm',
                    ],
                    'startup' => universalPodStartup(
                        'php',
                        'if [ -f public/index.php ] && command -v php >/dev/null; then exec php -S 0.0.0.0:$PORT -t public; fi; if [ -f index.php ] && command -v php >/dev/null; then exec php -S 0.0.0.0:$PORT index.php; fi; echo "[CPanCloud] Deploy your PHP application or set START_CMD."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'php artisan serve --host=0.0.0.0 --port=$PORT, php -S 0.0.0.0:$PORT -t public'),
                ],
                [
                    'slug' => 'pods-java',
                    'name' => 'Java Application',
                    'legacy_names' => ['Generic Java', 'Java Application'],
                    'description' => 'Universal Java runtime for Spring Boot, Quarkus, Ktor, Lavalink, and custom JAR applications.',
                    'docker_images' => [
                        'Java 21 (LTS)' => 'ghcr.io/cpancloud/pods-java:21',
                        'Java 17 (LTS)' => 'ghcr.io/cpancloud/pods-java:17',
                        'Java 11 (LTS)' => 'ghcr.io/cpancloud/pods-java:11',
                    ],
                    'fallback_images' => [
                        'Java 21 (LTS)' => 'ghcr.io/pterodactyl/yolks:java_21',
                        'Java 17 (LTS)' => 'ghcr.io/pterodactyl/yolks:java_17',
                        'Java 11 (LTS)' => 'ghcr.io/pterodactyl/yolks:java_11',
                    ],
                    'startup' => universalPodStartup(
                        'java',
                        'JAR=$(find . target build/libs -maxdepth 2 -name "*.jar" 2>/dev/null | head -n 1); if [ -n "$JAR" ]; then exec java -Xms128M -XX:MaxRAMPercentage=90.0 -Dserver.port=$PORT -jar "$JAR"; fi; echo "[CPanCloud] Upload your .jar or set START_CMD."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'java -Xms128M -XX:MaxRAMPercentage=90.0 -jar app.jar'),
                ],
                [
                    'slug' => 'pods-dotnet',
                    'name' => '.NET / C#',
                    'legacy_names' => ['Generic C#', '.NET / C#'],
                    'description' => 'Universal .NET SDK & ASP.NET Core runtime for C# web APIs, Blazor, and background workers.',
                    'docker_images' => [
                        '.NET 9.0' => 'ghcr.io/cpancloud/pods-dotnet:9.0',
                        '.NET 8.0 (LTS)' => 'ghcr.io/cpancloud/pods-dotnet:8.0',
                    ],
                    'fallback_images' => [
                        '.NET 8.0 (LTS)' => 'ghcr.io/pterodactyl/yolks:dotnet_8',
                    ],
                    'startup' => universalPodStartup(
                        'dotnet',
                        'CSPROJ=$(find . -maxdepth 2 -name "*.csproj" 2>/dev/null | head -n 1); if [ -n "$CSPROJ" ]; then exec dotnet run --project "$CSPROJ" --urls "http://0.0.0.0:$PORT"; fi; echo "[CPanCloud] Deploy your .NET project or set START_CMD."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'dotnet MyApp.dll --urls http://0.0.0.0:$PORT'),
                ],
                [
                    'slug' => 'pods-elixir',
                    'name' => 'Elixir',
                    'legacy_names' => ['Elixir'],
                    'description' => 'Universal Elixir & Phoenix runtime powered by Erlang/OTP.',
                    'docker_images' => [
                        'Elixir 1.18' => 'ghcr.io/cpancloud/pods-elixir:1.18',
                        'Elixir 1.17' => 'ghcr.io/cpancloud/pods-elixir:1.17',
                    ],
                    'fallback_images' => [
                        'Elixir 1.18' => 'ghcr.io/pterodactyl/yolks:elixir_latest',
                        'Elixir 1.17' => 'ghcr.io/pterodactyl/yolks:elixir_1.15',
                    ],
                    'startup' => universalPodStartup(
                        'elixir',
                        'if [ -f mix.exs ]; then mix deps.get && exec mix run --no-halt; fi; echo "[CPanCloud] Deploy your Elixir Mix project."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'mix phx.server, mix run --no-halt'),
                ],
                [
                    'slug' => 'pods-ruby',
                    'name' => 'Ruby',
                    'legacy_names' => ['Ruby', 'Ruby Generic'],
                    'description' => 'Universal Ruby + Bundler runtime for Ruby on Rails, Sinatra, and workers.',
                    'docker_images' => [
                        'Ruby 3.4' => 'ghcr.io/cpancloud/pods-ruby:3.4',
                        'Ruby 3.3' => 'ghcr.io/cpancloud/pods-ruby:3.3',
                    ],
                    'fallback_images' => [
                        'Ruby 3.4' => 'ghcr.io/pterodactyl/yolks:debian_bookworm',
                    ],
                    'startup' => universalPodStartup(
                        'ruby',
                        'if [ -f bin/rails ]; then exec bundle exec rails server -b 0.0.0.0 -p $PORT; fi; for f in app.rb main.rb server.rb; do [ -f "$f" ] && exec ruby "$f"; done; echo "[CPanCloud] Deploy your Ruby project."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'bundle exec puma -p $PORT, ruby app.rb'),
                ],
                [
                    'slug' => 'pods-static-web',
                    'name' => 'Static Web (Caddy)',
                    'legacy_names' => ['Static Web', 'Static Web (Caddy)'],
                    'description' => 'Ultra-lightweight Caddy static file and SPA web server.',
                    'docker_images' => [
                        'Caddy 2.9' => 'ghcr.io/cpancloud/pods-web:caddy',
                    ],
                    'fallback_images' => [
                        'Caddy 2.9' => 'ghcr.io/pterodactyl/yolks:debian_bookworm',
                    ],
                    'startup' => universalPodStartup(
                        'web',
                        'if command -v caddy >/dev/null; then exec caddy file-server --listen :$PORT --root .; fi; echo "[CPanCloud] Static Web requires ghcr.io/cpancloud/pods-web:caddy image."'
                    ),
                    'config' => $standardPodConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => $noopPodInstallScript,
                    ],
                    'variables' => universalPodVariables('auto', 'caddy file-server --listen :$PORT --root dist'),
                ],
                // Managed 1-Click Self-Hosted Apps (Clean, human image labels, zero Git clutter)
                [
                    'slug' => 'app-redis-7',
                    'name' => 'Redis 7',
                    'legacy_names' => ['Redis-7', 'Redis 7'],
                    'description' => 'In-memory key-value data store and message broker.',
                    'docker_images' => [
                        'Redis 7' => 'ghcr.io/cpancloud/pods-app:redis-7',
                    ],
                    'fallback_images' => [
                        'Redis 7' => 'ghcr.io/pterodactyl/yolks:redis_7',
                    ],
                    'startup' => 'redis-server --save 60 1 --dir /home/container/ --bind 0.0.0.0 --port {{SERVER_PORT}} --requirepass "{{SERVER_PASSWORD}}" --maxmemory {{SERVER_MEMORY}}mb',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"Ready to accept connections"}',
                        'logs' => '{}',
                        'stop' => '^C',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => "#!/bin/ash\nmkdir -p /mnt/server\necho '[CPanCloud] Redis 7 workspace initialized.'\n",
                    ],
                    'variables' => [
                        [
                            'name' => 'Redis Password',
                            'description' => 'Authentication password required by clients connecting to Redis.',
                            'env_variable' => 'SERVER_PASSWORD',
                            'default_value' => 'ChangeMeStrongPassword',
                            'user_viewable' => true,
                            'user_editable' => true,
                            'rules' => 'required|string|min:6|max:128',
                        ],
                    ],
                ],
                [
                    'slug' => 'app-uptime-kuma',
                    'name' => 'Uptime Kuma',
                    'legacy_names' => ['Uptime Kuma'],
                    'description' => 'Self-hosted uptime monitoring dashboard.',
                    'docker_images' => [
                        'Uptime Kuma (Node 20)' => 'ghcr.io/cpancloud/pods-app:uptime-kuma',
                    ],
                    'fallback_images' => [
                        'Uptime Kuma (Node 20)' => 'ghcr.io/pterodactyl/apps:uptimekuma',
                    ],
                    'startup' => 'node /home/container/server/server.js --port={{SERVER_PORT}}',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"Listening on"}',
                        'logs' => '{}',
                        'stop' => '^C',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\ncd /mnt/server\nif [ ! -f server/server.js ]; then git clone --depth 1 https://github.com/louislam/uptime-kuma.git . && npm run setup; fi\n",
                    ],
                    'variables' => [],
                ],
                [
                    'slug' => 'app-grafana',
                    'name' => 'Grafana',
                    'legacy_names' => ['Grafana'],
                    'description' => 'Observability & analytics dashboards.',
                    'docker_images' => [
                        'Grafana Runtime' => 'ghcr.io/cpancloud/pods-app:observability',
                    ],
                    'fallback_images' => [
                        'Grafana Runtime' => 'ghcr.io/pterodactyl/yolks:debian_bookworm',
                    ],
                    'startup' => './bin/grafana server web',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"HTTP Server Listen"}',
                        'logs' => '{}',
                        'stop' => '^C',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\necho '[CPanCloud] Grafana ready.'\n",
                    ],
                    'variables' => [
                        [
                            'name' => 'Grafana Version',
                            'description' => 'Grafana release version (or latest).',
                            'env_variable' => 'GRAFANA_VERSION',
                            'default_value' => 'latest',
                            'user_viewable' => true,
                            'user_editable' => true,
                            'rules' => 'required|string|max:20',
                        ],
                    ],
                ],
                [
                    'slug' => 'app-prometheus',
                    'name' => 'Prometheus',
                    'legacy_names' => ['Prometheus'],
                    'description' => 'Time-series metrics monitoring engine.',
                    'docker_images' => [
                        'Prometheus Runtime' => 'ghcr.io/cpancloud/pods-app:observability',
                    ],
                    'fallback_images' => [
                        'Prometheus Runtime' => 'ghcr.io/pterodactyl/yolks:debian_bookworm',
                    ],
                    'startup' => './prometheus --web.listen-address=0.0.0.0:{{SERVER_PORT}} --config.file=/home/container/prometheus.yml --storage.tsdb.path=/home/container/data --storage.tsdb.retention.time={{DATA_SAVE_TIME}}',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"Server is ready to receive web requests"}',
                        'logs' => '{}',
                        'stop' => '^C',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\necho '[CPanCloud] Prometheus ready.'\n",
                    ],
                    'variables' => [
                        [
                            'name' => 'Prometheus Version',
                            'description' => 'Prometheus release version.',
                            'env_variable' => 'PROMETHEUS_VERSION',
                            'default_value' => 'latest',
                            'user_viewable' => true,
                            'user_editable' => true,
                            'rules' => 'required|string|max:20',
                        ],
                        [
                            'name' => 'Retention Period',
                            'description' => 'Time-series retention period (e.g. 15d, 30d).',
                            'env_variable' => 'DATA_SAVE_TIME',
                            'default_value' => '15d',
                            'user_viewable' => true,
                            'user_editable' => true,
                            'rules' => 'required|string|max:16',
                        ],
                    ],
                ],
                [
                    'slug' => 'app-loki',
                    'name' => 'Loki',
                    'legacy_names' => ['Loki'],
                    'description' => 'Log aggregation system by Grafana Labs.',
                    'docker_images' => [
                        'Loki Runtime' => 'ghcr.io/cpancloud/pods-app:observability',
                    ],
                    'fallback_images' => [
                        'Loki Runtime' => 'ghcr.io/pterodactyl/yolks:debian_bookworm',
                    ],
                    'startup' => './loki-linux -config.file=loki-docker-config.yaml',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"Loki started"}',
                        'logs' => '{}',
                        'stop' => '^C',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\necho '[CPanCloud] Loki ready.'\n",
                    ],
                    'variables' => [
                        [
                            'name' => 'Loki Version',
                            'description' => 'Loki release version.',
                            'env_variable' => 'LOKI_VERSION',
                            'default_value' => 'latest',
                            'user_viewable' => true,
                            'user_editable' => true,
                            'rules' => 'required|string|max:20',
                        ],
                    ],
                ],
                [
                    'slug' => 'app-rabbitmq',
                    'name' => 'RabbitMQ',
                    'legacy_names' => ['RabbitMQ'],
                    'description' => 'Reliable message broker powered by Erlang/OTP.',
                    'docker_images' => [
                        'Erlang 26 (RabbitMQ)' => 'ghcr.io/cpancloud/pods-app:rabbitmq',
                    ],
                    'fallback_images' => [
                        'Erlang 26 (RabbitMQ)' => 'ghcr.io/pterodactyl/yolks:erlang_26',
                    ],
                    'startup' => './sbin/rabbitmq-server',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"completed with"}',
                        'logs' => '{}',
                        'stop' => '^C',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => "#!/bin/ash\necho '[CPanCloud] RabbitMQ ready.'\n",
                    ],
                    'variables' => [
                        [
                            'name' => 'RabbitMQ Version',
                            'description' => 'RabbitMQ release version.',
                            'env_variable' => 'RABBITMQ_VERSION',
                            'default_value' => 'latest',
                            'user_viewable' => true,
                            'user_editable' => true,
                            'rules' => 'required|string|max:20',
                        ],
                    ],
                ],
            ],
        ],

        // ═══════════════════════════════════════════════════════════════════
        // NEST: Minecraft (Java, Proxy, & Bedrock — Complete Curated Catalog)
        // ═══════════════════════════════════════════════════════════════════
        [
            'name' => 'Minecraft',
            'legacy_names' => ['Minecraft'],
            'description' => 'CPanCloud Minecraft Java, Proxy, and Bedrock server engines.',
            'service_type' => 'game_host',
            'eggs' => [
                [
                    'slug' => 'mc-paper',
                    'name' => 'Paper',
                    'legacy_names' => ['Paper'],
                    'description' => 'High-performance Spigot/Paper Minecraft Java server.',
                    'docker_images' => $javaGhcrImages,
                    'fallback_images' => $javaFallbackImages,
                    'startup' => 'java -Xms128M -XX:MaxRAMPercentage=95.0 -Dterminal.jline=false -Dterminal.ansi=true -jar {{SERVER_JARFILE}} nogui',
                    'config' => $mcConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => "#!/bin/ash\ncd /mnt/server\nVER=\"\${MINECRAFT_VERSION:-latest}\"\n[ \"\$VER\" = \"latest\" ] && VER=\$(curl -sSL https://versions.mcjars.app/api/v2/builds/PAPER | jq -r '.builds | keys | last')\nURL=\$(curl -sSL \"https://versions.mcjars.app/api/v2/builds/PAPER/\${VER}\" | jq -r '.builds[0].jarUrl')\n[ -n \"\$URL\" ] && [ \"\$URL\" != \"null\" ] && curl -sSL -o \"\${SERVER_JARFILE:-server.jar}\" \"\$URL\"\n",
                    ],
                    'variables' => [
                        ['name' => 'Minecraft Version', 'description' => 'Minecraft version or latest.', 'env_variable' => 'MINECRAFT_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string|max:20'],
                        ['name' => 'Server Jar File', 'description' => 'Name of the server jar file.', 'env_variable' => 'SERVER_JARFILE', 'default_value' => 'server.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/'],
                        ['name' => 'Build Number', 'description' => 'Specific Paper build number or latest.', 'env_variable' => 'BUILD_NUMBER', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:20'],
                    ],
                ],
                [
                    'slug' => 'mc-purpur',
                    'name' => 'Purpur',
                    'legacy_names' => ['Purpur'],
                    'description' => 'Drop-in replacement for Paper with extra gameplay & performance configuration.',
                    'docker_images' => $javaGhcrImages,
                    'fallback_images' => $javaFallbackImages,
                    'startup' => 'java -Xms128M -XX:MaxRAMPercentage=95.0 -Dterminal.jline=false -Dterminal.ansi=true -jar {{SERVER_JARFILE}} nogui',
                    'config' => $mcConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => "#!/bin/ash\ncd /mnt/server\nVER=\"\${MINECRAFT_VERSION:-latest}\"\n[ \"\$VER\" = \"latest\" ] && VER=\$(curl -sSL https://versions.mcjars.app/api/v2/builds/PURPUR | jq -r '.builds | keys | last')\nURL=\$(curl -sSL \"https://versions.mcjars.app/api/v2/builds/PURPUR/\${VER}\" | jq -r '.builds[0].jarUrl')\n[ -n \"\$URL\" ] && [ \"\$URL\" != \"null\" ] && curl -sSL -o \"\${SERVER_JARFILE:-server.jar}\" \"\$URL\"\n",
                    ],
                    'variables' => [
                        ['name' => 'Minecraft Version', 'description' => 'Minecraft version or latest.', 'env_variable' => 'MINECRAFT_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string|max:20'],
                        ['name' => 'Server Jar File', 'description' => 'Name of the server jar file.', 'env_variable' => 'SERVER_JARFILE', 'default_value' => 'server.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/'],
                        ['name' => 'Build Number', 'description' => 'Specific Purpur build number or latest.', 'env_variable' => 'BUILD_NUMBER', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:20'],
                    ],
                ],
                [
                    'slug' => 'mc-fabric',
                    'name' => 'Fabric',
                    'legacy_names' => ['Fabric'],
                    'description' => 'Lightweight modular modding toolchain for Minecraft Java Edition.',
                    'docker_images' => $javaGhcrImages,
                    'fallback_images' => $javaFallbackImages,
                    'startup' => 'java -Xms128M -XX:MaxRAMPercentage=95.0 -Dterminal.jline=false -Dterminal.ansi=true -jar {{SERVER_JARFILE}} nogui',
                    'config' => $mcConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => "#!/bin/ash\ncd /mnt/server\nVER=\"\${MINECRAFT_VERSION:-latest}\"\n[ \"\$VER\" = \"latest\" ] && VER=\$(curl -sSL https://versions.mcjars.app/api/v2/builds/FABRIC | jq -r '.builds | keys | last')\nURL=\$(curl -sSL \"https://versions.mcjars.app/api/v2/builds/FABRIC/\${VER}\" | jq -r '.builds[0].jarUrl')\n[ -n \"\$URL\" ] && [ \"\$URL\" != \"null\" ] && curl -sSL -o \"\${SERVER_JARFILE:-server.jar}\" \"\$URL\"\n",
                    ],
                    'variables' => [
                        ['name' => 'Minecraft Version', 'description' => 'Minecraft version or latest.', 'env_variable' => 'MINECRAFT_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string|max:20'],
                        ['name' => 'Server Jar File', 'description' => 'Name of the server jar file.', 'env_variable' => 'SERVER_JARFILE', 'default_value' => 'server.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/'],
                    ],
                ],
                [
                    'slug' => 'mc-forge',
                    'name' => 'Forge Minecraft',
                    'legacy_names' => ['Forge Minecraft'],
                    'description' => 'Minecraft Forge modded server.',
                    'docker_images' => $javaGhcrImages,
                    'fallback_images' => $javaFallbackImages,
                    'startup' => 'java -Xms128M -XX:MaxRAMPercentage=95.0 -Dterminal.jline=false -Dterminal.ansi=true $( [[ ! -f unix_args.txt ]] && printf %s "-jar {{SERVER_JARFILE}}" || printf %s "@unix_args.txt" ) nogui',
                    'config' => $mcConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\necho '[CPanCloud] Use Version Changer to install exact Forge builds.'\n",
                    ],
                    'variables' => [
                        ['name' => 'Server Jar File', 'description' => 'Server jar filename.', 'env_variable' => 'SERVER_JARFILE', 'default_value' => 'server.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/'],
                        ['name' => 'Minecraft Version', 'description' => 'Minecraft version.', 'env_variable' => 'MC_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:16'],
                        ['name' => 'Build Type', 'description' => 'Recommended or latest Forge build.', 'env_variable' => 'BUILD_TYPE', 'default_value' => 'recommended', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|in:recommended,latest'],
                        ['name' => 'Forge Version', 'description' => 'Optional explicit Forge version.', 'env_variable' => 'FORGE_VERSION', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|regex:/^[0-9\\.\\-]+$/'],
                    ],
                ],
                [
                    'slug' => 'mc-vanilla',
                    'name' => 'Vanilla Minecraft',
                    'legacy_names' => ['Vanilla Minecraft'],
                    'description' => 'Official Mojang Vanilla Minecraft Java server.',
                    'docker_images' => $javaGhcrImages,
                    'fallback_images' => $javaFallbackImages,
                    'startup' => 'java -Xms128M -XX:MaxRAMPercentage=95.0 -jar {{SERVER_JARFILE}} nogui',
                    'config' => $mcConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => "#!/bin/ash\ncd /mnt/server\nVER=\"\${VANILLA_VERSION:-latest}\"\n[ \"\$VER\" = \"latest\" ] && VER=\$(curl -sSL https://versions.mcjars.app/api/v2/builds/VANILLA | jq -r '.builds | keys | last')\nURL=\$(curl -sSL \"https://versions.mcjars.app/api/v2/builds/VANILLA/\${VER}\" | jq -r '.builds[0].jarUrl')\n[ -n \"\$URL\" ] && [ \"\$URL\" != \"null\" ] && curl -sSL -o \"\${SERVER_JARFILE:-server.jar}\" \"\$URL\"\n",
                    ],
                    'variables' => [
                        ['name' => 'Server Jar File', 'description' => 'Server jar filename.', 'env_variable' => 'SERVER_JARFILE', 'default_value' => 'server.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/'],
                        ['name' => 'Vanilla Version', 'description' => 'Minecraft version or latest.', 'env_variable' => 'VANILLA_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|between:3,20'],
                    ],
                ],
                [
                    'slug' => 'mc-sponge',
                    'name' => 'Sponge (SpongeVanilla)',
                    'legacy_names' => ['Sponge (SpongeVanilla)', 'SpongeVanilla'],
                    'description' => 'SpongeAPI Minecraft Java server.',
                    'docker_images' => $javaGhcrImages,
                    'fallback_images' => $javaFallbackImages,
                    'startup' => 'java -Xms128M -XX:MaxRAMPercentage=95.0 -jar {{SERVER_JARFILE}} nogui',
                    'config' => $mcConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => "#!/bin/ash\necho '[CPanCloud] Sponge ready.'\n",
                    ],
                    'variables' => [
                        ['name' => 'Sponge Version', 'description' => 'SpongeVanilla build version.', 'env_variable' => 'SPONGE_VERSION', 'default_value' => '1.12.2-7.3.0', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^([a-zA-Z0-9.\\-_]+)$/'],
                        ['name' => 'Server Jar File', 'description' => 'Server jar filename.', 'env_variable' => 'SERVER_JARFILE', 'default_value' => 'server.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/'],
                    ],
                ],
                [
                    'slug' => 'mc-bungeecord',
                    'name' => 'Bungeecord',
                    'legacy_names' => ['Bungeecord', 'BungeeCord'],
                    'description' => 'Minecraft proxy server for linking multi-server networks.',
                    'docker_images' => $javaGhcrImages,
                    'fallback_images' => $javaFallbackImages,
                    'startup' => 'java -Xms128M -XX:MaxRAMPercentage=95.0 -jar {{SERVER_JARFILE}}',
                    'config' => $proxyMcConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => "#!/bin/ash\ncd /mnt/server\nURL=\$(curl -sSL https://versions.mcjars.app/api/v2/builds/BUNGEECORD/latest | jq -r '.builds[0].jarUrl' 2>/dev/null || true)\n[ -n \"\$URL\" ] && [ \"\$URL\" != \"null\" ] && curl -sSL -o \"\${SERVER_JARFILE:-bungeecord.jar}\" \"\$URL\" || true\n",
                    ],
                    'variables' => [
                        ['name' => 'BungeeCord Version', 'description' => 'Build version or latest.', 'env_variable' => 'BUNGEE_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|alpha_num|between:1,12'],
                        ['name' => 'Proxy Jar File', 'description' => 'Jar filename.', 'env_variable' => 'SERVER_JARFILE', 'default_value' => 'bungeecord.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/'],
                    ],
                ],
                [
                    'slug' => 'mc-velocity',
                    'name' => 'Velocity',
                    'legacy_names' => ['Velocity'],
                    'description' => 'Modern high-performance PaperMC Minecraft proxy.',
                    'docker_images' => $javaGhcrImages,
                    'fallback_images' => $javaFallbackImages,
                    'startup' => 'java -Xms128M -XX:MaxRAMPercentage=95.0 -jar {{SERVER_JARFILE}}',
                    'config' => $proxyMcConfig,
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:alpine',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:alpine',
                        'entry' => 'ash',
                        'install' => "#!/bin/ash\ncd /mnt/server\nVER=\$(curl -sSL https://versions.mcjars.app/api/v2/builds/VELOCITY | jq -r '.builds | keys | last')\nURL=\$(curl -sSL \"https://versions.mcjars.app/api/v2/builds/VELOCITY/\${VER}\" | jq -r '.builds[0].jarUrl')\n[ -n \"\$URL\" ] && [ \"\$URL\" != \"null\" ] && curl -sSL -o \"\${SERVER_JARFILE:-velocity.jar}\" \"\$URL\"\n",
                    ],
                    'variables' => [
                        ['name' => 'Velocity Version', 'description' => 'Velocity version or latest.', 'env_variable' => 'VELOCITY_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:20'],
                        ['name' => 'Proxy Jar File', 'description' => 'Jar filename.', 'env_variable' => 'SERVER_JARFILE', 'default_value' => 'velocity.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^([\\w\\d._-]+)(\\.jar)$/'],
                    ],
                ],
                [
                    'slug' => 'mc-bedrock',
                    'name' => 'Vanilla Bedrock',
                    'legacy_names' => ['Vanilla Bedrock', 'Minecraft Bedrock'],
                    'description' => 'Official Mojang Minecraft Bedrock Dedicated Server (BDS) with auto Resource/Behavior Pack support.',
                    'docker_images' => [
                        'Bedrock Runtime (Debian)' => 'ghcr.io/cpancloud/games-bedrock:bds',
                    ],
                    'fallback_images' => [
                        'Bedrock Runtime (Debian)' => 'ghcr.io/pterodactyl/yolks:debian',
                    ],
                    'startup' => 'LD_LIBRARY_PATH=. ./bedrock_server',
                    'config' => [
                        'files' => json_encode([
                            'server.properties' => [
                                'parser' => 'properties',
                                'find' => ['server-port' => '{{server.build.default.port}}'],
                            ],
                        ], JSON_UNESCAPED_SLASHES),
                        'startup' => '{"done":"Server started."}',
                        'logs' => '{}',
                        'stop' => 'stop',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\ncd /mnt/server\nVER=\"\${BEDROCK_VERSION:-latest}\"\nif [ \"\$VER\" = \"latest\" ]; then\n  URL=\$(curl -sSL -A 'Mozilla/5.0' https://net-secondary.web.minecraft-services.net/api/v1.0/download/links | jq -r '.result.links[] | select(.downloadType==\"serverBedrockLinux\") | .downloadUrl' | head -n 1)\nelse\n  URL=\"https://www.minecraft.net/bedrockdedicatedserver/bin-linux/bedrock-server-\${VER}.zip\"\nfi\ncurl -sSL -A 'Mozilla/5.0' -o bedrock.zip \"\$URL\" && unzip -o bedrock.zip && rm -f bedrock.zip && chmod +x bedrock_server\n",
                    ],
                    'variables' => [
                        ['name' => 'Bedrock Version', 'description' => 'Bedrock Dedicated Server version or latest.', 'env_variable' => 'BEDROCK_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:32'],
                    ],
                ],
                [
                    'slug' => 'mc-pmmp',
                    'name' => 'PocketMine-MP',
                    'legacy_names' => ['PocketMine-MP', 'PMMP'],
                    'description' => 'PHP-based extensible Minecraft Bedrock server software with Poggit plugin support.',
                    'docker_images' => [
                        'PocketMine-MP (PHP 8.3)' => 'ghcr.io/cpancloud/games-bedrock:pmmp-php83',
                    ],
                    'fallback_images' => [
                        'PocketMine-MP (PHP 8.3)' => 'ghcr.io/pterodactyl/yolks:debian',
                    ],
                    'startup' => './bin/php7/bin/php ./PocketMine-MP.phar --no-wizard --disable-ansi',
                    'config' => [
                        'files' => json_encode([
                            'server.properties' => [
                                'parser' => 'properties',
                                'find' => ['server-port' => '{{server.build.default.port}}'],
                            ],
                        ], JSON_UNESCAPED_SLASHES),
                        'startup' => '{"done":"Done ("}',
                        'logs' => '{}',
                        'stop' => 'stop',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\ncd /mnt/server\ncurl -sSL https://github.com/pmmp/PocketMine-MP/releases/latest/download/PocketMine-MP.phar -o PocketMine-MP.phar\n",
                    ],
                    'variables' => [
                        ['name' => 'PMMP Version', 'description' => 'PocketMine-MP release tag or latest.', 'env_variable' => 'VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:32'],
                    ],
                ],
                [
                    'slug' => 'mc-endstone',
                    'name' => 'Endstone',
                    'legacy_names' => ['Endstone'],
                    'description' => 'Plugin API layer for official Minecraft Bedrock Dedicated Server.',
                    'docker_images' => [
                        'Endstone (Python 3.12)' => 'ghcr.io/cpancloud/games-bedrock:endstone-py312',
                    ],
                    'fallback_images' => [
                        'Endstone (Python 3.12)' => 'ghcr.io/pterodactyl/yolks:python_3.12',
                    ],
                    'startup' => 'endstone --yes',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"Server started."}',
                        'logs' => '{}',
                        'stop' => 'stop',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\necho '[CPanCloud] Endstone initialized.'\n",
                    ],
                    'variables' => [
                        ['name' => 'Endstone Version', 'description' => 'Endstone PyPI version or latest.', 'env_variable' => 'ENDSTONE_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:32'],
                    ],
                ],
            ],
        ],

        // ═══════════════════════════════════════════════════════════════════
        // NEST: GTA & Roleplay (FiveM, RedM, open.mp / SA-MP)
        // ═══════════════════════════════════════════════════════════════════
        [
            'name' => 'GTA & Roleplay',
            'legacy_names' => ['GTA & Roleplay', 'GTA'],
            'description' => 'CPanCloud GTA multiplayer runtimes (FiveM, RedM, open.mp / SA-MP).',
            'service_type' => 'game_host',
            'eggs' => [
                [
                    'slug' => 'gta-fivem',
                    'name' => 'FiveM',
                    'legacy_names' => ['FiveM'],
                    'description' => 'Cfx.re FiveM FXServer runtime with txAdmin support.',
                    'docker_images' => [
                        'FiveM FXServer (Debian)' => 'ghcr.io/cpancloud/games-gta:debian',
                    ],
                    'fallback_images' => [
                        'FiveM FXServer (Debian)' => 'ghcr.io/pterodactyl/yolks:debian',
                    ],
                    'startup' => './alpine/opt/cfx-server/ld-musl-x86_64.so.1 --library-path "./alpine/usr/lib/v8/:./alpine/lib/:./alpine/usr/lib/" -- ./alpine/opt/cfx-server/FXServer +set citizen_dir ./alpine/opt/cfx-server/citizen/ +set sv_licenseKey {{FIVEM_LICENSE}} +set steam_webApiKey {{STEAM_WEBAPIKEY}} +set sv_maxclients {{MAX_PLAYERS}} +set serverProfile default +set txAdminPort {{TXADMIN_PORT}} +exec server.cfg',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"Started resource"}',
                        'logs' => '{}',
                        'stop' => 'quit',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\ncd /mnt/server\nURL=\$(curl -sSL https://changelogs-live.fivem.net/api/changelog/versions/linux/server | jq -r '.recommended_download')\ncurl -sSL -o fx.tar.xz \"\$URL\" && tar -xf fx.tar.xz && rm -f fx.tar.xz\n",
                    ],
                    'variables' => [
                        ['name' => 'FiveM License Key', 'description' => 'Cfx.re Keymaster license key.', 'env_variable' => 'FIVEM_LICENSE', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string|max:128'],
                        ['name' => 'FXServer Artifact Version', 'description' => 'Artifact build (recommended, latest, or build number).', 'env_variable' => 'FIVEM_VERSION', 'default_value' => 'recommended', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:32'],
                        ['name' => 'Max Players', 'description' => 'Maximum slots.', 'env_variable' => 'MAX_PLAYERS', 'default_value' => '48', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|integer|between:1,2048'],
                        ['name' => 'txAdmin Port', 'description' => 'Secondary allocation port for txAdmin.', 'env_variable' => 'TXADMIN_PORT', 'default_value' => '40120', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|integer|between:1025,65535'],
                        ['name' => 'Steam Web API Key', 'description' => 'Optional Steam Web API Key.', 'env_variable' => 'STEAM_WEBAPIKEY', 'default_value' => 'none', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string|max:64'],
                    ],
                ],
                [
                    'slug' => 'gta-redm',
                    'name' => 'RedM',
                    'legacy_names' => ['RedM', 'Red M'],
                    'description' => 'Cfx.re RedM multiplayer server for Red Dead Redemption 2.',
                    'docker_images' => [
                        'RedM FXServer (Debian)' => 'ghcr.io/cpancloud/games-gta:debian',
                    ],
                    'fallback_images' => [
                        'RedM FXServer (Debian)' => 'ghcr.io/pterodactyl/yolks:debian',
                    ],
                    'startup' => './alpine/opt/cfx-server/ld-musl-x86_64.so.1 --library-path "./alpine/usr/lib/v8/:./alpine/lib/:./alpine/usr/lib/" -- ./alpine/opt/cfx-server/FXServer +set citizen_dir ./alpine/opt/cfx-server/citizen/ +set gamename rdr3 +set sv_licenseKey {{FIVEM_LICENSE}} +set sv_maxclients {{MAX_PLAYERS}} +exec server.cfg',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"Started resource"}',
                        'logs' => '{}',
                        'stop' => 'quit',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\ncd /mnt/server\nURL=\$(curl -sSL https://changelogs-live.fivem.net/api/changelog/versions/linux/server | jq -r '.recommended_download')\ncurl -sSL -o fx.tar.xz \"\$URL\" && tar -xf fx.tar.xz && rm -f fx.tar.xz\n",
                    ],
                    'variables' => [
                        ['name' => 'RedM License Key', 'description' => 'Cfx.re Keymaster license key.', 'env_variable' => 'FIVEM_LICENSE', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string|max:128'],
                        ['name' => 'Artifact Version', 'description' => 'FXServer artifact version.', 'env_variable' => 'REDM_VERSION', 'default_value' => 'recommended', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:32'],
                        ['name' => 'Max Players', 'description' => 'Maximum slots.', 'env_variable' => 'MAX_PLAYERS', 'default_value' => '32', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|integer|between:1,1024'],
                    ],
                ],
                [
                    'slug' => 'gta-openmp',
                    'name' => 'SA-MP / open.mp',
                    'legacy_names' => ['SA-MP', 'open.mp', 'SA-MP / open.mp'],
                    'description' => 'Modern open.mp & SA-MP GTA San Andreas multiplayer server.',
                    'docker_images' => [
                        'open.mp (Debian)' => 'ghcr.io/cpancloud/games-gta:debian',
                    ],
                    'fallback_images' => [
                        'open.mp (Debian)' => 'ghcr.io/pterodactyl/yolks:debian',
                    ],
                    'startup' => './omp-server',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"Server started"}',
                        'logs' => '{}',
                        'stop' => '^C',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\ncd /mnt/server\nURL=\$(curl -sSL https://api.github.com/repos/openmultiplayer/open.mp/releases/latest | jq -r '.assets[] | select(.name | test(\"linux-x86.*\\\\.tar\\\\.gz$\")) | .browser_download_url' | head -n 1)\n[ -n \"\$URL\" ] && curl -sSL -o omp.tar.gz \"\$URL\" && tar -xzf omp.tar.gz --strip-components=1 && rm -f omp.tar.gz && chmod +x omp-server\n",
                    ],
                    'variables' => [
                        ['name' => 'open.mp Version', 'description' => 'Release version tag or latest.', 'env_variable' => 'VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:32'],
                    ],
                ],
            ],
        ],

        // ═══════════════════════════════════════════════════════════════════
        // NEST: Rust & Steam Survival Games (Clean Branding, GHCR Images)
        // ═══════════════════════════════════════════════════════════════════
        [
            'name' => 'Rust',
            'legacy_names' => ['Rust'],
            'description' => 'CPanCloud Rust Dedicated Server with Vanilla, Oxide (uMod), and Carbon support.',
            'service_type' => 'game_host',
            'eggs' => [
                [
                    'slug' => 'game-rust',
                    'name' => 'Rust',
                    'legacy_names' => ['Rust'],
                    'description' => 'Rust Dedicated Server supporting Vanilla, Oxide, and Carbon frameworks.',
                    'docker_images' => [
                        'Rust Runtime (Debian)' => 'ghcr.io/cpancloud/games-steam:debian',
                    ],
                    'fallback_images' => [
                        'Rust Runtime (Debian)' => 'ghcr.io/pterodactyl/games:rust',
                    ],
                    'startup' => './RustDedicated -batchmode +server.port {{SERVER_PORT}} +server.queryport {{QUERY_PORT}} +server.identity "rust" +rcon.port {{RCON_PORT}} +rcon.web true +server.hostname "{{HOSTNAME}}" +server.level "{{LEVEL}}" +server.description "{{DESCRIPTION}}" +server.url "{{SERVER_URL}}" +server.maxplayers {{MAX_PLAYERS}} +rcon.password "{{RCON_PASS}}" +server.saveinterval {{SAVEINTERVAL}} +app.port {{APP_PORT}} $( [ -z "${MAP_URL}" ] && printf %s "+server.worldsize \"{{WORLD_SIZE}}\" +server.seed \"{{WORLD_SEED}}\"" || printf %s "+server.levelurl {{MAP_URL}}" ) {{ADDITIONAL_ARGS}}',
                    'config' => [
                        'files' => '{}',
                        'startup' => '{"done":"Server startup complete"}',
                        'logs' => '{}',
                        'stop' => 'quit',
                    ],
                    'script' => [
                        'container' => 'ghcr.io/cpancloud/installer:debian',
                        'fallback_container' => 'ghcr.io/pterodactyl/installers:debian',
                        'entry' => 'bash',
                        'install' => "#!/bin/bash\necho '[CPanCloud] Rust runtime ready.'\n",
                    ],
                    'variables' => [
                        ['name' => 'Hostname', 'description' => 'Server display name.', 'env_variable' => 'HOSTNAME', 'default_value' => 'CPanCloud Rust Server', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:64'],
                        ['name' => 'Framework', 'description' => 'Modding framework (vanilla, oxide, carbon).', 'env_variable' => 'FRAMEWORK', 'default_value' => 'vanilla', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|in:vanilla,oxide,carbon'],
                        ['name' => 'Level', 'description' => 'World map type.', 'env_variable' => 'LEVEL', 'default_value' => 'Procedural Map', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:32'],
                        ['name' => 'Description', 'description' => 'Server description.', 'env_variable' => 'DESCRIPTION', 'default_value' => 'Hosted on CPanCloud', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:255'],
                        ['name' => 'Server URL', 'description' => 'Optional website URL.', 'env_variable' => 'SERVER_URL', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|url'],
                        ['name' => 'World Size', 'description' => 'Map size (1000-6000).', 'env_variable' => 'WORLD_SIZE', 'default_value' => '3000', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|integer'],
                        ['name' => 'World Seed', 'description' => 'Optional map seed.', 'env_variable' => 'WORLD_SEED', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string'],
                        ['name' => 'Max Players', 'description' => 'Maximum player slots.', 'env_variable' => 'MAX_PLAYERS', 'default_value' => '40', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|integer'],
                        ['name' => 'Query Port', 'description' => 'Steam Query port.', 'env_variable' => 'QUERY_PORT', 'default_value' => '27017', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|integer'],
                        ['name' => 'RCON Port', 'description' => 'WebRCON port.', 'env_variable' => 'RCON_PORT', 'default_value' => '28016', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|integer'],
                        ['name' => 'RCON Password', 'description' => 'WebRCON password.', 'env_variable' => 'RCON_PASS', 'default_value' => 'ChangeMeRcon', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|regex:/^[\\w.-]*$/|max:64'],
                        ['name' => 'Save Interval', 'description' => 'World auto-save interval (seconds).', 'env_variable' => 'SAVEINTERVAL', 'default_value' => '60', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|integer'],
                        ['name' => 'App Port', 'description' => 'Rust+ companion app port.', 'env_variable' => 'APP_PORT', 'default_value' => '28082', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|integer'],
                        ['name' => 'Custom Map URL', 'description' => 'Optional direct .map URL.', 'env_variable' => 'MAP_URL', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|url'],
                        ['name' => 'Additional Arguments', 'description' => 'Extra launch flags.', 'env_variable' => 'ADDITIONAL_ARGS', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string'],
                    ],
                ],
            ],
        ],

        // ═══════════════════════════════════════════════════════════════════
        // NEST: Steam & Survival Games (CS2, ARK, Palworld, Zomboid, ETS2, Assetto Corsa, Icarus)
        // ═══════════════════════════════════════════════════════════════════
        [
            'name' => 'Steam & Survival Games',
            'legacy_names' => ['Steam & Survival Games', 'Other Games'],
            'description' => 'CPanCloud SteamCMD dedicated game servers.',
            'service_type' => 'game_host',
            'eggs' => [
                [
                    'slug' => 'game-cs2',
                    'name' => 'Counter-Strike 2',
                    'legacy_names' => ['Counter-Strike 2', 'Counter-Strike: Global Offensive'],
                    'description' => 'Valve Counter-Strike 2 dedicated server.',
                    'docker_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/cpancloud/games-steam:debian'],
                    'fallback_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/pterodactyl/games:source'],
                    'startup' => './game/bin/linuxsteamrt64/cs2 -dedicated +ip 0.0.0.0 -port {{SERVER_PORT}} +map {{SRCDS_MAP}} -maxplayers {{MAX_PLAYERS}} +sv_setsteamaccount {{STEAM_ACC}}',
                    'config' => ['files' => '{}', 'startup' => '{"done":"Host activate"}', 'logs' => '{}', 'stop' => 'quit'],
                    'script' => ['container' => 'ghcr.io/cpancloud/installer:debian', 'fallback_container' => 'ghcr.io/pterodactyl/installers:debian', 'entry' => 'bash', 'install' => "#!/bin/bash\necho '[CPanCloud] CS2 ready.'\n"],
                    'variables' => [
                        ['name' => 'Default Map', 'description' => 'Starting map.', 'env_variable' => 'SRCDS_MAP', 'default_value' => 'de_dust2', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|alpha_dash'],
                        ['name' => 'Steam GSLT Token', 'description' => 'Game Server Login Token.', 'env_variable' => 'STEAM_ACC', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string|max:64'],
                        ['name' => 'Max Players', 'description' => 'Maximum players.', 'env_variable' => 'MAX_PLAYERS', 'default_value' => '16', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|integer|between:2,64'],
                        ['name' => 'Steam App ID', 'description' => 'SteamCMD App ID.', 'env_variable' => 'SRCDS_APPID', 'default_value' => '730', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|numeric'],
                    ],
                ],
                [
                    'slug' => 'game-palworld',
                    'name' => 'Palworld',
                    'legacy_names' => ['Palworld'],
                    'description' => 'Palworld Dedicated Server.',
                    'docker_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/cpancloud/games-steam:debian'],
                    'fallback_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/pterodactyl/games:source'],
                    'startup' => './PalServer.sh -port={{SERVER_PORT}} -players={{MAX_PLAYERS}} -useperfthreads -NoAsyncLoadingThread -UseMultithreadForDS',
                    'config' => ['files' => '{}', 'startup' => '{"done":"Running"}', 'logs' => '{}', 'stop' => '^C'],
                    'script' => ['container' => 'ghcr.io/cpancloud/installer:debian', 'fallback_container' => 'ghcr.io/pterodactyl/installers:debian', 'entry' => 'bash', 'install' => "#!/bin/bash\necho '[CPanCloud] Palworld ready.'\n"],
                    'variables' => [
                        ['name' => 'Max Players', 'description' => 'Maximum player slots.', 'env_variable' => 'MAX_PLAYERS', 'default_value' => '32', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|integer|between:1,64'],
                        ['name' => 'Auto Update', 'description' => 'Run SteamCMD update on boot.', 'env_variable' => 'AUTO_UPDATE', 'default_value' => '1', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|boolean'],
                        ['name' => 'Steam App ID', 'description' => 'SteamCMD App ID.', 'env_variable' => 'SRCDS_APPID', 'default_value' => '2394010', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|numeric'],
                    ],
                ],
                [
                    'slug' => 'game-zomboid',
                    'name' => 'Project Zomboid',
                    'legacy_names' => ['Project Zomboid'],
                    'description' => 'Project Zomboid multiplayer survival server.',
                    'docker_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/cpancloud/games-steam:debian'],
                    'fallback_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/pterodactyl/games:source'],
                    'startup' => './start-server.sh -servername {{SERVER_NAME}} -adminpassword {{ADMIN_PASSWORD}}',
                    'config' => ['files' => '{}', 'startup' => '{"done":"SERVER STARTED"}', 'logs' => '{}', 'stop' => 'quit'],
                    'script' => ['container' => 'ghcr.io/cpancloud/installer:debian', 'fallback_container' => 'ghcr.io/pterodactyl/installers:debian', 'entry' => 'bash', 'install' => "#!/bin/bash\necho '[CPanCloud] Project Zomboid ready.'\n"],
                    'variables' => [
                        ['name' => 'Server Name', 'description' => 'Save & configuration name.', 'env_variable' => 'SERVER_NAME', 'default_value' => 'cpancloud_pz', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:40'],
                        ['name' => 'Admin Password', 'description' => 'In-game admin password.', 'env_variable' => 'ADMIN_PASSWORD', 'default_value' => 'ChangeMeAdmin', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:64'],
                        ['name' => 'Beta Branch', 'description' => 'Steam branch (public, unstable, legacy41).', 'env_variable' => 'BETA_BRANCH', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string|max:32'],
                        ['name' => 'Steam App ID', 'description' => 'SteamCMD App ID.', 'env_variable' => 'SRCDS_APPID', 'default_value' => '380870', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|numeric'],
                    ],
                ],
                [
                    'slug' => 'game-ets2',
                    'name' => 'Euro Truck Simulator 2',
                    'legacy_names' => ['Euro Truck Simulator 2'],
                    'description' => 'ETS2 Convoy Dedicated Server.',
                    'docker_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/cpancloud/games-steam:debian'],
                    'fallback_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/pterodactyl/games:source'],
                    'startup' => './bin/linux_x64/eurotrucks2_server',
                    'config' => ['files' => '{}', 'startup' => '{"done":"Session started"}', 'logs' => '{}', 'stop' => '^C'],
                    'script' => ['container' => 'ghcr.io/cpancloud/installer:debian', 'fallback_container' => 'ghcr.io/pterodactyl/installers:debian', 'entry' => 'bash', 'install' => "#!/bin/bash\necho '[CPanCloud] ETS2 Convoy ready.'\n"],
                    'variables' => [
                        ['name' => 'Steam App ID', 'description' => 'SteamCMD App ID.', 'env_variable' => 'SRCDS_APPID', 'default_value' => '1948160', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|numeric'],
                    ],
                ],
                [
                    'slug' => 'game-assetto-corsa',
                    'name' => 'Assetto Corsa',
                    'legacy_names' => ['Assetto Corsa'],
                    'description' => 'Assetto Corsa racing dedicated server.',
                    'docker_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/cpancloud/games-steam:debian'],
                    'fallback_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/pterodactyl/games:source'],
                    'startup' => './acServer',
                    'config' => ['files' => '{}', 'startup' => '{"done":"Server started"}', 'logs' => '{}', 'stop' => '^C'],
                    'script' => ['container' => 'ghcr.io/cpancloud/installer:debian', 'fallback_container' => 'ghcr.io/pterodactyl/installers:debian', 'entry' => 'bash', 'install' => "#!/bin/bash\necho '[CPanCloud] Assetto Corsa ready.'\n"],
                    'variables' => [
                        ['name' => 'Steam App ID', 'description' => 'SteamCMD App ID.', 'env_variable' => 'SRCDS_APPID', 'default_value' => '302550', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|numeric'],
                    ],
                ],
                [
                    'slug' => 'game-icarus',
                    'name' => 'Icarus',
                    'legacy_names' => ['Icarus'],
                    'description' => 'Icarus dedicated co-op survival server.',
                    'docker_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/cpancloud/games-steam:debian'],
                    'fallback_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/pterodactyl/games:source'],
                    'startup' => './IcarusServer.sh -Port={{SERVER_PORT}} -QueryPort={{QUERY_PORT}} -SteamServerName="{{SERVER_NAME}}"',
                    'config' => ['files' => '{}', 'startup' => '{"done":"LogIcarus"}', 'logs' => '{}', 'stop' => '^C'],
                    'script' => ['container' => 'ghcr.io/cpancloud/installer:debian', 'fallback_container' => 'ghcr.io/pterodactyl/installers:debian', 'entry' => 'bash', 'install' => "#!/bin/bash\necho '[CPanCloud] Icarus ready.'\n"],
                    'variables' => [
                        ['name' => 'Server Name', 'description' => 'Display server name.', 'env_variable' => 'SERVER_NAME', 'default_value' => 'CPanCloud Icarus', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:64'],
                        ['name' => 'Query Port', 'description' => 'Steam Query port.', 'env_variable' => 'QUERY_PORT', 'default_value' => '27015', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|integer'],
                        ['name' => 'Steam App ID', 'description' => 'SteamCMD App ID.', 'env_variable' => 'SRCDS_APPID', 'default_value' => '2089300', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|numeric'],
                    ],
                ],
            ],
        ],

        // ═══════════════════════════════════════════════════════════════════
        // NEST: Source Engine (Update ARK & existing Source Eggs to clean GHCR)
        // ═══════════════════════════════════════════════════════════════════
        [
            'name' => 'Source Engine',
            'legacy_names' => ['Source Engine'],
            'description' => 'Cleaned Source Engine & ARK server definitions.',
            'service_type' => 'game_host',
            'eggs' => [
                [
                    'slug' => 'game-ark',
                    'name' => 'Ark: Survival Evolved',
                    'legacy_names' => ['Ark: Survival Evolved', 'ARK Survival'],
                    'description' => 'ARK: Survival Evolved dedicated server (CPanCloud standardized).',
                    'docker_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/cpancloud/games-steam:debian'],
                    'fallback_images' => ['SteamCMD Runtime (Debian)' => 'ghcr.io/pterodactyl/games:source'],
                    'startup' => 'cd ShooterGame/Binaries/Linux && ./ShooterGameServer {{SERVER_MAP}}?listen?SessionName="{{SESSION_NAME}}"?ServerPassword={{ARK_PASSWORD}}?ServerAdminPassword={{ARK_ADMIN_PASSWORD}}?Port={{SERVER_PORT}}?RCONPort={{RCON_PORT}}?QueryPort={{QUERY_PORT}}?RCONEnabled=True$( [ "$BATTLE_EYE" == "1" ] || printf %s " -NoBattlEye" ) -server {{ARGS}} -log',
                    'config' => ['files' => '{}', 'startup' => '{"done":"Setting breakpad minidump"}', 'logs' => '{}', 'stop' => '^C'],
                    'script' => ['container' => 'ghcr.io/cpancloud/installer:debian', 'fallback_container' => 'ghcr.io/pterodactyl/installers:debian', 'entry' => 'bash', 'install' => "#!/bin/bash\necho '[CPanCloud] ARK ready.'\n"],
                    'variables' => [
                        ['name' => 'Server Password', 'description' => 'Optional join password.', 'env_variable' => 'ARK_PASSWORD', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|alpha_dash|between:1,100'],
                        ['name' => 'Admin Password', 'description' => 'RCON/Admin password.', 'env_variable' => 'ARK_ADMIN_PASSWORD', 'default_value' => 'ChangeMeAdmin', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|alpha_dash|between:1,100'],
                        ['name' => 'Server Map', 'description' => 'ARK map name.', 'env_variable' => 'SERVER_MAP', 'default_value' => 'TheIsland', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:32'],
                        ['name' => 'Session Name', 'description' => 'Server browser display name.', 'env_variable' => 'SESSION_NAME', 'default_value' => 'CPanCloud ARK Server', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|string|max:128'],
                        ['name' => 'RCON Port', 'description' => 'RCON port.', 'env_variable' => 'RCON_PORT', 'default_value' => '27020', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|numeric'],
                        ['name' => 'Query Port', 'description' => 'Steam Query port.', 'env_variable' => 'QUERY_PORT', 'default_value' => '27015', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|numeric'],
                        ['name' => 'Auto Update', 'description' => 'Update on startup.', 'env_variable' => 'AUTO_UPDATE', 'default_value' => '0', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|boolean'],
                        ['name' => 'BattlEye', 'description' => 'Enable BattlEye anti-cheat.', 'env_variable' => 'BATTLE_EYE', 'default_value' => '1', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'required|boolean'],
                        ['name' => 'Steam App ID', 'description' => 'SteamCMD App ID.', 'env_variable' => 'SRCDS_APPID', 'default_value' => '376030', 'user_viewable' => true, 'user_editable' => false, 'rules' => 'required|numeric'],
                        ['name' => 'Extra Args', 'description' => 'Additional startup parameters.', 'env_variable' => 'ARGS', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => 'nullable|string'],
                    ],
                ],
            ],
        ],
    ],
];

// Write master catalog.json
file_put_contents(
    $baseDir . '/eggs/catalog.json',
    json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"
);

// Export individual Pterodactyl PTDL_v2 JSON files
$count = 0;
foreach ($catalog['nests'] as $nest) {
    $isPods = ($nest['service_type'] ?? '') === 'pods';
    $outDir = $isPods ? $podsDir : $gamesDir;
    foreach ($nest['eggs'] as $egg) {
        $ptdl = [
            '_comment' => 'CPanCloud Standardized Egg (PTDL_v2) - Pure Runtime, Zero Git Variables',
            'meta' => ['version' => 'PTDL_v2', 'update_url' => null],
            'exported_at' => gmdate('c'),
            'name' => $egg['name'],
            'author' => $catalog['author'],
            'description' => $egg['description'],
            'features' => null,
            'docker_images' => $egg['docker_images'],
            'file_denylist' => [],
            'startup' => $egg['startup'],
            'config' => $egg['config'],
            'scripts' => [
                'installation' => [
                    'script' => $egg['script']['install'],
                    'container' => $egg['script']['container'],
                    'entrypoint' => $egg['script']['entry'],
                ],
            ],
            'variables' => array_map(fn (array $v) => [
                'name' => $v['name'],
                'description' => $v['description'],
                'env_variable' => $v['env_variable'],
                'default_value' => $v['default_value'],
                'user_viewable' => $v['user_viewable'],
                'user_editable' => $v['user_editable'],
                'rules' => $v['rules'],
                'field_type' => 'text',
            ], $egg['variables']),
        ];
        file_put_contents(
            "{$outDir}/egg-{$egg['slug']}.json",
            json_encode($ptdl, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"
        );
        $count++;
    }
}

echo "Generated catalog.json and {$count} PTDL_v2 egg files successfully.\n";
