<?php

/**
 * FieldMapper 使用示例
 * 演示如何在HTTP API中使用字段映射来保护数据库字段名
 */

// 引入Composer自动加载
require_once __DIR__ . '/../vendor/autoload.php';

use Flynn\FieldMapper\FieldMapper;

// 创建映射器实例
$mapper = new FieldMapper();

// 示例1: 单个字段映射
 echo "=== 示例1: 单个字段映射 ===\n";

$realFields = [
    'user_id',
    'password_hash',
    'email_address',
    'credit_card_number',
    'social_security_number'
];

echo "原始字段名 → 映射后的安全字段名:\n";
foreach ($realFields as $realField) {
    $safeField = $mapper->mapField($realField);
    echo "$realField → $safeField\n";
}

// 示例2: API响应中使用字段映射
echo "\n=== 示例2: API响应中使用字段映射 ===\n";

// 模拟从数据库获取的数据
$userData = [
    'user_id' => 123,
    'username' => 'johndoe',
    'email_address' => 'john@example.com',
    'password_hash' => 'hashed_password_value',
    'created_at' => '2023-01-01 12:00:00',
    'profile' => [
        'full_name' => 'John Doe',
        'phone_number' => '123-456-7890',
        'address' => [
            'street_address' => '123 Main St',
            'zip_code' => '12345'
        ]
    ]
];

// 映射数据，隐藏真实字段名
echo "映射前的数据（部分）:\n";
print_r(array_slice($userData, 0, 3)); // 只显示部分原始数据

echo "\n映射后的数据（API响应）:\n";
$mappedUserData = $mapper->mapArray($userData);
print_r($mappedUserData);

// 示例3: 处理API请求
echo "\n=== 示例3: 处理API请求 ===\n";

// 模拟来自客户端的请求数据（已使用映射后的字段名）
$requestData = [
    'abc' => 'new_username', // 假设abc映射到username
    'def' => 'new_email@example.com', // 假设def映射到email_address
    'ghi' => [
        'jkl' => 'New Full Name', // 嵌套字段也已映射
        'mno' => '987-654-3210'
    ]
];

echo "客户端请求数据（使用安全字段名）:\n";
print_r($requestData);

// 反向映射，获取原始字段名
echo "\n反向映射后的数据（用于数据库操作）:\n";
$originalRequestData = $mapper->reverseMapArray($requestData);
print_r($originalRequestData);

// 示例4: 持久化映射关系
echo "\n=== 示例4: 持久化映射关系 ===\n";

// 保存映射关系到文件
$mappingFile = __DIR__ . '/mappings.json';
if ($mapper->saveMappingsToJson($mappingFile)) {
    echo "映射关系已保存到: $mappingFile\n";
    
    // 显示保存的映射内容
    echo "\n保存的映射关系:\n";
    $savedMappings = json_decode(file_get_contents($mappingFile), true);
    print_r($savedMappings['mappings']);
    
    // 从文件加载映射关系
    $newMapper = new FieldMapper();
    if ($newMapper->loadMappingsFromJson($mappingFile)) {
        echo "\n成功加载映射关系！\n";
        
        // 验证加载的映射是否正确
        $testField = 'user_id';
        echo "验证映射: $testField → " . $newMapper->mapField($testField) . "\n";
        echo "应该与之前的映射相同: " . $mapper->mapField($testField) . "\n";
    }
    
    // 清理示例文件
    unlink($mappingFile);
    echo "\n示例文件已清理。\n";
}

// 示例5: 批量处理多个请求
echo "\n=== 示例5: 批量处理多个请求 ===\n";

// 模拟多个API响应
$responses = [
    [
        'user_id' => 1,
        'username' => 'user1',
        'last_login' => '2023-01-01'
    ],
    [
        'user_id' => 2,
        'username' => 'user2',
        'last_login' => '2023-01-02'
    ]
];

echo "批量映射多个响应:\n";
$mappedResponses = array_map(function($response) use ($mapper) {
    return $mapper->mapArray($response);
}, $responses);

print_r($mappedResponses);

echo "\n=== 示例完成！===\n";
echo "提示: 在实际应用中，建议将FieldMapper注册为单例，确保映射关系的一致性。\n";
echo "对于Laravel项目，可以使用提供的服务提供者进行集成。\n";