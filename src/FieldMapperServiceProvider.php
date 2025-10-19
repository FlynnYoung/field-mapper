<?php

namespace Flynn\FieldMapper;

// 创建一个基本的ServiceProvider类作为基类
class ServiceProvider {
    protected $app;
    public function __construct($app) { $this->app = $app; }
    public function mergeConfigFrom($path, $key) {}
    public function publishes(array $paths, $groups = null) {}
    public function boot() {}
    public function register() {}
}

// 定义FieldMapperServiceProvider类
class FieldMapperServiceProvider extends ServiceProvider {

/**
 * Laravel服务提供者，用于在Laravel框架中注册FieldMapper服务
 */
class FieldMapperServiceProvider extends ServiceProvider
{
    /**
     * 注册服务
     *
     * @return void
     */
    public function register()
    {
        // 合并配置
        $this->mergeConfigFrom(
            __DIR__ . '/../config/field-mapper.php', 'field-mapper'
        );
        
        // 绑定FieldMapper实例到服务容器
        if (isset($this->app)) {
            $this->app->singleton('field-mapper', function ($app) {
                // 安全地获取配置
                $config = method_exists($app, 'config') && method_exists($app->config, 'get') 
                    ? $app->config->get('field-mapper', []) 
                    : [];
                
                // 在Laravel环境中，处理缓存配置
                if ($config['cache_type'] === 'file' && empty($config['file_path'])) {
                    $config['file_path'] = function_exists('storage_path') 
                        ? storage_path('app/field-mapper.json') 
                        : __DIR__ . '/../storage/app/field-mapper.json';
                }
                
                // 处理Redis配置
                if ($config['cache_type'] === 'redis' && !isset($config['redis_instance'])) {
                    try {
                        // 检查Redis扩展是否可用
                        if (!class_exists('Redis') && !class_exists('Predis\Client')) {
                            // Redis扩展和Predis都不可用，降级到文件缓存
                            $config['cache_type'] = 'file';
                            $config['file_path'] = function_exists('storage_path') 
                                ? storage_path('app/field-mapper.json') 
                                : __DIR__ . '/../storage/app/field-mapper.json';
                        } else {
                            // 尝试使用Laravel的Redis连接
                            if (class_exists('Illuminate\Support\Facades\Redis')) {
                                try {
                                    if (method_exists($app, 'make') && $app->make('redis') && method_exists($app->make('redis'), 'connection')) {
                                        $redis = $app->make('redis')->connection();
                                        // 检查是否是Predis或Redis实例
                                        if (method_exists($redis, 'client')) {
                                            $redis = $redis->client();
                                        }
                                        // 验证连接是否有效
                                        if (method_exists($redis, 'ping')) {
                                            $redis->ping();
                                        } else if (method_exists($redis, 'command')) {
                                            $redis->command('ping');
                                        }
                                        $config['redis'] = $redis;
                                    } else {
                                        throw new \Exception('Redis connection not available');
                                    }
                                } catch (\Exception $e) {
                                    // Laravel Redis连接失败，降级到文件缓存
                                    $config['cache_type'] = 'file';
                                    $config['file_path'] = function_exists('storage_path') 
                                        ? storage_path('app/field-mapper.json') 
                                        : __DIR__ . '/../storage/app/field-mapper.json';
                                }
                            } else {
                                // 尝试创建新的Redis实例
                                try {
                                    if (class_exists('Redis')) {
                                        $redis = new Redis();
                                        $redis->connect(
                                            $config['redis']['host'] ?? 'localhost',
                                            $config['redis']['port'] ?? 6379
                                        );
                                        if (!empty($config['redis']['password'])) {
                                            $redis->auth($config['redis']['password']);
                                        }
                                        if (isset($config['redis']['database']) && $config['redis']['database'] !== 0) {
                                            $redis->select($config['redis']['database']);
                                        }
                                        // 验证连接
                                        $redis->ping();
                                        $config['redis'] = $redis;
                                    } else {
                                        // Redis扩展不可用，降级到文件缓存
                                        $config['cache_type'] = 'file';
                                        $config['file_path'] = function_exists('storage_path') 
                                            ? storage_path('app/field-mapper.json') 
                                            : __DIR__ . '/../storage/app/field-mapper.json';
                                    }
                                } catch (\Exception $e) {
                                    // Redis连接失败，降级到文件缓存
                                    $config['cache_type'] = 'file';
                                    $config['file_path'] = function_exists('storage_path') 
                                        ? storage_path('app/field-mapper.json') 
                                        : __DIR__ . '/../storage/app/field-mapper.json';
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        // Redis连接失败，回退到文件缓存
                        $config['cache_type'] = 'file';
                        $config['file_path'] = function_exists('storage_path') 
                            ? storage_path('app/field-mapper.json') 
                            : __DIR__ . '/../storage/app/field-mapper.json';
                    }
                }
                
                // 创建FieldMapper实例
                $mapper = new FieldMapper($config);
                
                // 如果使用文件缓存，尝试加载映射
                if ($config['cache_type'] === 'file' && !empty($config['file_path'])) {
                    $mapper->loadMappingsFromJson($config['file_path']);
                }
                
                return $mapper;
            });
            
            // 提供一个别名
            if (method_exists($this->app, 'alias')) {
                $this->app->alias('field-mapper', FieldMapper::class);
            }
            
            // 如果配置了自动保存，注册应用关闭事件
            if (method_exists($this->app, 'config') && method_exists($this->app->config, 'get') && 
                $this->app->config->get('field-mapper.auto_save', true) && method_exists($this->app, 'terminating')) {
                $this->app->terminating(function () {
                    if (method_exists($this->app, 'make')) {
                        $mapper = $this->app->make('field-mapper');
                        
                        // 使用saveToCache方法保存到配置的存储位置
                        if (method_exists($mapper, 'saveToCache')) {
                            $mapper->saveToCache();
                        }
                    }
                });
            }
        }
    }
    
    /**
     * 引导服务
     *
     * @return void
     */
    public function boot()
    {
        // 发布配置文件
        $configPath = function_exists('config_path') 
            ? config_path('field-mapper.php') 
            : __DIR__ . '/../config/field-mapper.php';
        
        $this->publishes([
            __DIR__ . '/../config/field-mapper.php' => $configPath,
        ], 'config');
    }
    
    /**
     * 获取提供的服务
     *
     * @return array
     */
    public function provides()
    {
        return ['field-mapper', FieldMapper::class];
    }
}