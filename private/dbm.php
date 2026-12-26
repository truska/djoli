<?php
require_once __DIR__ . '/db.php';

/** Separate, lazily opened master database connection used by CMS tooling. */
class DBM extends DB
{
    protected const CONFIG_FILE = __DIR__ . '/master-database-config.php';
}
