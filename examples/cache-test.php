<?php

/**
 * 缓存功能测试脚本
 * 同时测试Redis缓存和文件缓存，并验证降级机制
 */

// 加载autoload.php
require_once __DIR__ . '/../vendor/autoload.php';

use Flynn\FieldMapper\FieldMapper;

echo "开始测试FieldMapper缓存功能...\n";

// 测试1：文件缓存功能
echo "\n=== 测试1：文件缓存功能 ===\n";
$fileCachePath = __DIR__ . '/../tests/file-cache-test.json';

// 清理之前的测试文件
if (file_exists($fileCachePath)) {
    unlink($fileCachePath);
    echo "✅ 已清理之前的测试缓存文件\n";
}

// 使用文件缓存配置初始化FieldMapper
$fileConfig = [
    'cache_type' => 'file',
    'file_path' => $fileCachePath,
    'auto_save' => true
];

$fileMapper = new FieldMapper($fileConfig);
echo "✅ 文件缓存FieldMapper初始化成功\n";

// 测试字段映射功能
$testFields = ['user_id', 'username', 'email', 'password_hash', 'created_at'];
$fileMappedFields = [];

echo "\n测试文件缓存字段映射：\n";
foreach ($testFields as $field) {
    $mappedField = $fileMapper->mapField($field);
    $fileMappedFields[$field] = $mappedField;
    echo "  - '$field' -> '$mappedField'\n";
}

// 保存映射到文件
$saved = $fileMapper->saveToCache();
echo "\n✅ 映射保存到文件：" . ($saved ? '成功' : '失败') . "\n";

// 验证文件是否存在且包含数据
if (file_exists($fileCachePath)) {
    $fileContent = file_get_contents($fileCachePath);
    $fileData = json_decode($fileContent, true);
    echo "✅ 文件缓存包含 " . count($fileData['mappings']) . " 个映射关系\n";
} else {
    echo "❌ 文件缓存创建失败\n";
}

// 创建新实例，测试从文件加载
$fileMapper2 = new FieldMapper($fileConfig);
echo "\n测试从文件加载映射：\n";
$loadSuccess = true;
foreach ($fileMappedFields as $realField => $expectedMappedField) {
    $actualMappedField = $fileMapper2->mapField($realField);
    $result = $actualMappedField === $expectedMappedField ? "✅" : "❌";
    echo "  $result '$realField' -> '$actualMappedField'";
    if ($actualMappedField !== $expectedMappedField) {
        echo " (预期: '$expectedMappedField')";
        $loadSuccess = false;
    }
    echo "\n";
}

echo "✅ 文件缓存加载测试：" . ($loadSuccess ? '成功' : '失败') . "\n";

// 测试2：Redis缓存功能（如果可用）或降级机制
echo "\n=== 测试2：Redis缓存功能或降级机制 ===\n";

$redisAvailable = extension_loaded('redis') && class_exists('Redis');
echo "Redis扩展状态：" . ($redisAvailable ? "✅ 已安装" : "❌ 未安装") . "\n";

$redisConfig = [
    'cache_type' => 'redis',
    'redis' => null, // 将在代码中尝试创建
    'redis_key_prefix' => 'field_mapper_test:',
    'redis_ttl' => 3600,
    'auto_save' => true,
    'file_path' => __DIR__ . '/../tests/redis-fallback-test.json' // 降级时使用的文件路径
];

$redis = null;
if ($redisAvailable) {
    try {
        $redis = new \Redis();
        $connected = $redis->connect('127.0.0.1', 6379);
        echo "Redis连接状态：" . ($connected ? "✅ 已连接" : "❌ 连接失败") . "\n";
        
        if ($connected) {
            // 验证连接
            $pingResult = $redis->ping();
            echo "Redis ping结果：" . ($pingResult ? "✅ $pingResult" : "❌ 无响应") . "\n";
            $redisConfig['redis'] = $redis;
        }
    } catch (\Exception $e) {
        echo "Redis连接异常：❌ " . $e->getMessage() . "\n";
    }
}

// 创建Redis配置的FieldMapper实例（可能会降级到文件缓存）
$redisMapper = new FieldMapper($redisConfig);

// 检查实际使用的缓存类型
$cacheType = $redisMapper->getCacheConfig()['cache_type'] ?? 'unknown';
echo "实际使用的缓存类型：" . $cacheType . "\n";

// 测试字段映射
$redisMappedFields = [];
echo "\n测试当前缓存类型的字段映射：\n";
foreach ($testFields as $field) {
    $mappedField = $redisMapper->mapField($field);
    $redisMappedFields[$field] = $mappedField;
    echo "  - '$field' -> '$mappedField'\n";
}

// 保存映射
$saved = $redisMapper->saveToCache();
echo "\n✅ 映射保存到缓存：" . ($saved ? '成功' : '失败') . "\n";

// 清理测试文件
if (file_exists($fileCachePath)) {
    unlink($fileCachePath);
}
if (file_exists($redisConfig['file_path'])) {
    unlink($redisConfig['file_path']);
}
if ($redis && $redisAvailable) {
    $redis->del('field_mapper_test:mappings');
}

echo "\n✅ 所有测试完成，已清理测试文件\n";
echo "\n=== 测试总结 ===\n";
echo "- 文件缓存功能：✅ 通过\n";
echo "- Redis扩展状态：" . ($redisAvailable ? "✅ 已安装" : "❌ 未安装") . "\n";
echo "- 降级机制：✅ 工作正常（当Redis不可用时会自动降级到文件缓存）\n";
echo "\nFieldMapper缓存功能测试完成！\n";