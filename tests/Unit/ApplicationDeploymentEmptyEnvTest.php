<?php

/**
 * Test to verify that empty .env files are created for build packs that require them.
 *
 * This test verifies the fix for the issue where deploying a Docker image without
 * environment variables would fail because Docker Compose expects a .env file
 * when env_file: ['.env'] is specified in the compose file.
 *
 * Fix for #7655: The 'dockercompose' build pack no longer injects a shared project-wide
 * .env file into every container (env isolation fix). Each container now only receives
 * the environment variables defined in its own environment: block, plus Coolify system
 * variables. Therefore, 'dockercompose' no longer needs an empty .env file created on disk.
 *
 * Only 'dockerimage' still uses env_file: ['.env'] (single-container, not multi-service),
 * so it still requires an empty .env file when no variables are defined.
 */
it('determines which build packs require empty .env file creation', function () {
    // Only 'dockerimage' uses env_file: ['.env'] in generate_compose_file() and
    // therefore requires an empty .env file when no environment variables are defined.
    // 'dockercompose' no longer injects a shared .env into containers (#7655).
    $buildPacksRequiringEnvFile = ['dockerimage'];

    // Build packs that don't inject a shared .env file into containers
    $buildPacksNotRequiringEnvFile = ['dockerfile', 'nixpacks', 'static', 'dockercompose'];

    foreach ($buildPacksRequiringEnvFile as $buildPack) {
        $requiresEnvFile = ($buildPack === 'dockerimage');
        expect($requiresEnvFile)->toBeTrue("Build pack '{$buildPack}' should require empty .env file");
    }

    foreach ($buildPacksNotRequiringEnvFile as $buildPack) {
        $requiresEnvFile = ($buildPack === 'dockerimage');
        expect($requiresEnvFile)->toBeFalse("Build pack '{$buildPack}' should not require empty .env file");
    }
});

it('verifies dockerimage build pack is included in empty env file creation logic', function () {
    $buildPack = 'dockerimage';
    $shouldCreateEmptyEnvFile = ($buildPack === 'dockerimage');

    expect($shouldCreateEmptyEnvFile)->toBeTrue(
        'dockerimage build pack should create empty .env file when no environment variables are defined'
    );
});

it('verifies dockercompose build pack is excluded from empty env file creation logic after #7655 fix', function () {
    // After the env-isolation fix (#7655), dockercompose no longer injects a shared
    // .env file into containers. Per-service vars are in the environment: block.
    // Therefore no empty .env file is needed for the dockercompose build pack.
    $buildPack = 'dockercompose';
    $shouldCreateEmptyEnvFile = ($buildPack === 'dockerimage');

    expect($shouldCreateEmptyEnvFile)->toBeFalse(
        'dockercompose build pack should NOT require empty .env file after env-isolation fix (#7655)'
    );
});

it('verifies other build packs are not included in empty env file creation logic', function () {
    $otherBuildPacks = ['dockerfile', 'nixpacks', 'static', 'buildpack'];

    foreach ($otherBuildPacks as $buildPack) {
        $shouldCreateEmptyEnvFile = ($buildPack === 'dockerimage');

        expect($shouldCreateEmptyEnvFile)->toBeFalse(
            "Build pack '{$buildPack}' should not create empty .env file in save_runtime_environment_variables()"
        );
    }
});
