<?php
/**
 * Central config. In production, pull JWT_SECRET from an environment
 * variable (e.g. set via Kubernetes Secret) instead of hardcoding it.
 */

define('DB_PATH', __DIR__ . '/../../data/db.json');

define('JWT_SECRET', getenv('JWT_SECRET') ?: 'digiboard-dev-secret-change-in-prod');
define('JWT_TTL_SECONDS', 12 * 60 * 60); // 12 hours
