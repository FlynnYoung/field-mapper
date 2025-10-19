<?php

namespace Flynn\FieldMapper\ThinkPHP\Tests;

use think\App;
use think\facade\Config;
use Flynn\FieldMapper\FieldMapper;
use PHPUnit\Framework\TestCase;

/**
 * ThinkPHP环境下的FieldMapper测试
 */
class FieldMapperTest extends TestCase
{
    /**
     * @var App
     */
    protected $app;
    
    /**
     * @var FieldMapper
     */
    protected $mapper;
    
    /**
     * 测试前准备
     */
    protected function setUp(): void
    {
        // 创建测试应用实例
        $basePath = dirname(__DIR__, 3) . '/';
        $this->app = new App($basePath);
        
        // 创建runtime目录
        $runtimePath = $basePath . 'runtime/';
        if (!is_dir($runtimePath)) {
            mkdir($runtimePath, 0755, true);
        }
        
        // 设置测试配置
        Config::set([
            'mapping_file' => 'test_field_mapper.json',
            'auto_save' => false
        ], 'field_mapper');
        
        // 创建FieldMapper实例
        $this->mapper = new FieldMapper();
    }
    
    /**
     * 测试基本字段映射功能
     */
    public function testFieldMapping()
    {
        // 测试映射单个字段
        $realField = 'user_id';
        $mappedField = $this->mapper->mapField($realField);
        
        // 验证映射字段符合要求：长度<=6，使用[a-z_-]
        $this->assertLessThanOrEqual(6, strlen($mappedField));
        $this->assertMatchesRegularExpression('/^[a-z][a-z_-]{0,5}$/', $mappedField);
        
        // 验证反向映射
        $this->assertEquals($realField, $this->mapper->reverseMapField($mappedField));
    }
    
    /**
     * 测试数组映射功能
     */
    public function testArrayMapping()
    {
        // 模拟数据库查询结果
        $userData = [
            'user_id' => 1,
            'username' => 'testuser',
            'email_address' => 'test@example.com',
            'password_hash' => 'hashed_value',
            'profile' => [
                'nickname' => '测试用户',
                'phone_number' => '13800138000'
            ]
        ];
        
        // 正向映射
        $mappedData = $this->mapper->mapArray($userData);
        
        // 验证所有键都被映射
        $this->assertCount(count($userData), $mappedData);
        
        // 验证嵌套数组也被映射
        $this->assertIsArray($mappedData[array_keys($mappedData)[4]]);
        $this->assertCount(2, $mappedData[array_keys($mappedData)[4]]);
        
        // 验证所有映射字段都符合规则
        foreach (array_keys($mappedData) as $key) {
            $this->assertLessThanOrEqual(6, strlen($key));
            $this->assertMatchesRegularExpression('/^[a-z][a-z_-]{0,5}$/', $key);
        }
        
        // 反向映射
        $reversedData = $this->mapper->reverseMapArray($mappedData);
        
        // 验证反向映射后的数据与原始数据相同
        $this->assertEquals($userData, $reversedData);
    }
    
    /**
     * 测试映射唯一性
     */
    public function testMappingUniqueness()
    {
        $fields = [
            'id', 'title', 'content', 'author', 'created_at',
            'updated_at', 'status', 'view_count', 'category_id', 'tags'
        ];
        
        $mappedFields = [];
        foreach ($fields as $field) {
            $mappedFields[] = $this->mapper->mapField($field);
        }
        
        // 验证所有映射字段都是唯一的
        $this->assertEquals(count($fields), count(array_unique($mappedFields)));
    }
    
    /**
     * 测试ThinkPHP环境下的路径处理
     */
    public function testThinkPHPPathHandling()
    {
        // 创建临时映射文件
        $tempFile = $this->app->getRuntimePath() . 'test_mapping.json';
        
        // 保存映射
        $this->mapper->mapField('test_field');
        $saveResult = $this->mapper->saveMappingsToJson($tempFile);
        
        // 验证保存成功
        $this->assertTrue($saveResult);
        $this->assertFileExists($tempFile);
        
        // 创建新的映射器并加载映射
        $newMapper = new FieldMapper();
        $loadResult = $newMapper->loadMappingsFromJson($tempFile);
        
        // 验证加载成功
        $this->assertTrue($loadResult);
        
        // 验证映射已正确加载
        $this->assertEquals($this->mapper->getMappings(), $newMapper->getMappings());
        
        // 清理临时文件
        if (file_exists($tempFile)) {
            unlink($tempFile);
        }
    }
}