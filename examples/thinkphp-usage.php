<?php

/**
 * FieldMapper在ThinkPHP8框架中的使用示例
 * 
 * 本示例演示了如何在ThinkPHP8项目中集成和使用FieldMapper
 */

// 步骤1: 安装并配置
/*
// 安装FieldMapper包
composer require flynn/field-mapper

// 在config/service.php中注册服务
return [
    'services' => [
        '\Flynn\FieldMapper\ThinkPHP\FieldMapperService',
    ],
];

// 或在app/provider.php中添加
return [
    '\Flynn\FieldMapper\ThinkPHP\FieldMapperService',
];

// 复制配置文件到项目中（可选）
// cp vendor/flynn/field-mapper/src/ThinkPHP/config/field_mapper.php config/field_mapper.php

// 配置中间件（可选，自动处理请求和响应）
// 在app/middleware.php中添加
return [
    '\Flynn\FieldMapper\ThinkPHP\middleware\FieldMapperMiddleware',
];
*/

// 步骤2: 在控制器中使用FieldMapper
/*
namespace app\controller;

use app\BaseController;
use think\facade\Db;
use think\facade\App;

class UserController extends BaseController
{
    // 示例1: 手动使用FieldMapper
    public function list()
    {
        // 获取FieldMapper实例
        $mapper = App::get('field-mapper');
        
        // 查询用户数据
        $users = Db::name('users')
            ->field(['id', 'username', 'email', 'created_at'])
            ->select()
            ->toArray();
        
        // 映射字段名
        $mappedUsers = [];
        foreach ($users as $user) {
            $mappedUsers[] = $mapper->mapArray($user);
        }
        
        // 返回映射后的数据
        return json([
            'code' => 200,
            'data' => $mappedUsers,
            'message' => 'success'
        ]);
    }
    
    // 示例2: 处理请求数据（反向映射）
    public function create()
    {
        // 获取FieldMapper实例
        $mapper = App::get('field-mapper');
        
        // 获取请求数据
        $data = $this->request->param();
        
        // 反向映射请求数据（将安全字段转换为真实字段）
        $realData = $mapper->reverseMapArray($data);
        
        // 验证并保存数据
        // 例如: $this->validate($realData, 'User');
        // Db::name('users')->insert($realData);
        
        return json([
            'code' => 200,
            'message' => 'User created successfully'
        ]);
    }
    
    // 示例3: 复杂查询与关联映射
    public function detail($id)
    {
        // 获取FieldMapper实例
        $mapper = App::get('field-mapper');
        
        // 查询用户及其关联数据
        $user = Db::name('users')
            ->where('id', $id)
            ->with('profile,posts')
            ->find();
        
        // 映射嵌套数据
        $mappedUser = $mapper->mapArray($user);
        
        return json([
            'code' => 200,
            'data' => $mappedUser
        ]);
    }
}
*/

// 步骤3: 使用中间件自动处理（推荐）
/*
// 当配置了中间件后，无需在每个控制器中手动处理映射
// 所有JSON请求和响应都会自动处理字段映射

namespace app\controller;

use app\BaseController;
use think\facade\Db;

class ProductController extends BaseController
{
    // 示例: 中间件会自动处理映射
    public function index()
    {
        // 查询商品数据
        // 不需要手动映射，中间件会自动处理响应数据
        return Db::name('products')->select();
    }
    
    public function store()
    {
        // 获取请求数据
        // 不需要手动反向映射，中间件已将安全字段转换为真实字段
        $data = $this->request->param();
        
        // 直接使用转换后的数据（已映射为真实字段名）
        Db::name('products')->insert($data);
        
        return json(['message' => 'Product created']);
    }
}
*/

// 步骤4: 自定义使用场景
/*
namespace app\service;

use think\facade\App;

class DataService
{
    protected $mapper;
    
    public function __construct()
    {
        $this->mapper = App::get('field-mapper');
    }
    
    // 导出数据时的映射处理
    public function prepareExportData($query)
    {
        $data = $query->select()->toArray();
        $mappedData = [];
        
        foreach ($data as $row) {
            // 映射字段并处理导出格式
            $mappedRow = $this->mapper->mapArray($row);
            
            // 可以添加额外处理，如日期格式化等
            foreach ($mappedRow as &$value) {
                if (is_numeric($value) && strtotime($value)) {
                    $value = date('Y-m-d H:i:s', $value);
                }
            }
            
            $mappedData[] = $mappedRow;
        }
        
        return $mappedData;
    }
    
    // 导入数据时的映射处理
    public function processImportData($rows)
    {
        $processedRows = [];
        
        foreach ($rows as $row) {
            // 反向映射字段名，将导入数据转换为数据库字段
            $realRow = $this->mapper->reverseMapArray($row);
            $processedRows[] = $realRow;
        }
        
        return $processedRows;
    }
}
*/

echo "ThinkPHP8使用示例文件已创建，请按照注释中的说明进行集成和使用。\n";