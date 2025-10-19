<?php

/**
 * Redis缓存测试脚本
 * 本脚本用于测试FieldMapper的Redis缓存功能
 */

// 条件导入Redis类，避免在Redis扩展不存在时出错
if (class_exists('Redis')) {
    use Redis as RedisClass;
} else {
    // 定义一个模拟的Redis类，避免语法错误
    class RedisClass {
        public function connect($host, $port) { return false; }
        public function auth($password) { return false; }
        public function select($database) { return false; }
        public function ping() { return false; }
        public function del($key) { return false; }
        public function get($key) { return false; }
    }
}

// 检查是否安装了Redis扩展
if (!extension_loaded('redis')) {
    echo "错误：未安装Redis扩展，请先安装Redis扩展\n";
    echo "可以通过 'pecl install redis' 安装Redis扩展\n";
    exit(1);
}

// 加载autoload.php
require_once __DIR__ . '/../vendor/autoload.php';

use Flynn\FieldMapper\FieldMapper;

// 创建Redis实例
$redis = new \Redis();

try {
    // 连接到本地Redis服务器
    $connected = $redis->connect('127.0.0.1', 6379);
    if (!$connected) {
        echo "错误：无法连接到Redis服务器，请确保Redis服务正在运行\n";
        exit(1);
    }
    echo "✅ 成功连接到Redis服务器\n";
    
    // 清理测试缓存
    $redis->del('field_mapper:mappings');
    echo "✅ 已清理测试缓存\n";
    
    // 使用Redis配置初始化FieldMapper
    $config = [
        'cache_type' => 'redis',
        'redis' => $redis,
        'redis_key_prefix' => 'field_mapper:',
        'redis_ttl' => 3600,
        'auto_save' => true
    ];
    
    $mapper = new FieldMapper($config);
    echo "✅ FieldMapper初始化成功（使用Redis缓存）\n";
    
    // 测试字段映射功能
    echo "\n测试字段映射功能：\n";
    $fields = ['user_id', 'username', 'email', 'password_hash', 'created_at'];
    $mappedFields = [];
    
    foreach ($fields as $field) {
        $mappedField = $mapper->mapField($field);
        $mappedFields[$field] = $mappedField;
        echo "  - 真实字段 '$field' 映射为 '$mappedField'\n";
    }
    
    // 保存映射到Redis
    $saved = $mapper->saveToCache();
    echo "\n✅ 映射关系已保存到Redis：" . ($saved ? '成功' : '失败') . "\n";
    
    // 验证Redis中是否保存了数据
    $redisData = $redis->get('field_mapper:mappings');
    if ($redisData) {
        $decodedData = json_decode($redisData, true);
        echo "✅ Redis中存储的映射数量：" . count($decodedData['mappings']) . "\n";
        echo "  存储的时间戳：" . date('Y-m-d H:i:s', $decodedData['timestamp']) . "\n";
    } else {
        echo "❌ Redis中未找到映射数据\n";
    }
    
    // 创建新的FieldMapper实例，测试从Redis加载映射
    echo "\n测试从Redis加载映射关系：\n";
    $mapper2 = new FieldMapper($config);
    
    // 验证字段映射是否正确加载
    foreach ($mappedFields as $realField => $expectedMappedField) {
        $actualMappedField = $mapper2->mapField($realField);
        $result = $actualMappedField === $expectedMappedField ? "✅" : "❌";
        echo "  $result '$realField' -> '$actualMappedField'";
        if ($actualMappedField !== $expectedMappedField) {
            echo " (预期: '$expectedMappedField')";
        }
        echo "\n";
    }
    
    echo "\n✅ Redis缓存功能测试完成！\n";
    
} catch (Exception $e) {
    echo "❌ 测试过程中发生错误: " . $e->getMessage() . "\n";
    echo "错误文件: " . $e->getFile() . " (行: " . $e->getLine() . ")\n";
    echo "错误堆栈: " . $e->getTraceAsString() . "\n";
    exit(1);
}

// 清理测试缓存
$redis->del('field_mapper:mappings');
echo "✅ 已清理测试缓存\n";