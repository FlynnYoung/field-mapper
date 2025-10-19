<?php

namespace Flynn\FieldMapper\Tests;

use Flynn\FieldMapper\FieldMapper;
use PHPUnit\Framework\TestCase;

class FieldMapperTest extends TestCase
{
    /**
     * @var FieldMapper
     */
    protected $mapper;

    protected function setUp(): void
    {
        $this->mapper = new FieldMapper();
    }

    public function testMapField()
    {
        $realField = 'user_password';
        $mappedField = $this->mapper->mapField($realField);
        
        // 验证映射字段符合要求：长度<=6，使用[a-z_-]
        $this->assertLessThanOrEqual(6, strlen($mappedField));
        $this->assertMatchesRegularExpression('/^[a-z][a-z_-]{0,5}$/', $mappedField);
        
        // 验证同一字段多次映射得到相同结果
        $this->assertEquals($mappedField, $this->mapper->mapField($realField));
    }

    public function testReverseMapField()
    {
        $realField = 'sensitive_data';
        $mappedField = $this->mapper->mapField($realField);
        
        // 验证反向映射可以得到原始字段名
        $this->assertEquals($realField, $this->mapper->reverseMapField($mappedField));
        
        // 验证不存在的映射返回null
        $this->assertNull($this->mapper->reverseMapField('non_existent_field'));
    }

    public function testMapArray()
    {
        $data = [
            'user_id' => 1,
            'email_address' => 'test@example.com',
            'password_hash' => 'hashed_password',
            'profile' => [
                'full_name' => 'Test User',
                'phone_number' => '123456789'
            ]
        ];
        
        $mappedData = $this->mapper->mapArray($data);
        
        // 验证所有键都被映射
        $this->assertCount(count($data), $mappedData);
        
        // 验证嵌套数组也被映射
        $this->assertIsArray($mappedData[array_keys($mappedData)[3]]);
        $this->assertCount(2, $mappedData[array_keys($mappedData)[3]]);
        
        // 验证所有映射字段都符合规则
        foreach (array_keys($mappedData) as $key) {
            $this->assertLessThanOrEqual(6, strlen($key));
            $this->assertMatchesRegularExpression('/^[a-z][a-z_-]{0,5}$/', $key);
            
            if (is_array($mappedData[$key])) {
                foreach (array_keys($mappedData[$key]) as $nestedKey) {
                    $this->assertLessThanOrEqual(6, strlen($nestedKey));
                    $this->assertMatchesRegularExpression('/^[a-z][a-z_-]{0,5}$/', $nestedKey);
                }
            }
        }
    }

    public function testReverseMapArray()
    {
        $originalData = [
            'user_id' => 1,
            'email' => 'test@example.com'
        ];
        
        $mappedData = $this->mapper->mapArray($originalData);
        $reversedData = $this->mapper->reverseMapArray($mappedData);
        
        // 验证反向映射后的数据与原始数据相同
        $this->assertEquals($originalData, $reversedData);
    }

    public function testFieldUniqueness()
    {
        $fields = [
            'field1', 'field2', 'field3', 'field4', 'field5',
            'field6', 'field7', 'field8', 'field9', 'field10'
        ];
        
        $mappedFields = [];
        foreach ($fields as $field) {
            $mappedFields[] = $this->mapper->mapField($field);
        }
        
        // 验证所有映射字段都是唯一的
        $this->assertEquals(count($fields), count(array_unique($mappedFields)));
    }

    public function testSaveAndLoadMappings()
    {
        // 创建一些映射
        $this->mapper->mapField('field1');
        $this->mapper->mapField('field2');
        
        // 保存映射到临时文件
        $tempFile = tempnam(sys_get_temp_dir(), 'field_mapper_test');
        $this->mapper->saveMappingsToJson($tempFile);
        
        // 创建新的映射器并加载映射
        $newMapper = new FieldMapper();
        $loadResult = $newMapper->loadMappingsFromJson($tempFile);
        
        // 验证加载成功
        $this->assertTrue($loadResult);
        
        // 验证映射已正确加载
        $this->assertEquals($this->mapper->getMappings(), $newMapper->getMappings());
        
        // 清理临时文件
        unlink($tempFile);
    }
}