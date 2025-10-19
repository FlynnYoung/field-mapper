<?php

namespace Flynn\FieldMapper\ThinkPHP;

// 条件导入ThinkPHP的Service类，避免在非ThinkPHP环境中出错
if (class_exists('think\Service')) {
    use think\Service;
} else {
    // 创建一个模拟的Service类以避免错误
    class Service {
        protected $app;
        public function __construct($app) { $this->app = $app; }
        public function register() {}
        public function boot() {}
    }
}

// 导入FieldMapper
use Flynn\FieldMapper\FieldMapper;

// 条件导入ThinkPHP的App类
if (class_exists('think\facade\App')) {
    use think\facade\App;
}

// 条件导入Redis类，避免在Redis扩展不存在时出错
if (class_exists('Redis')) {
    use Redis as RedisClass;
} else {
    // 定义一个模拟的Redis类，避免语法错误
    class RedisClass {}
}

/**
 * ThinkPHP服务类，用于在ThinkPHP框架中注册FieldMapper服务
 */
class FieldMapperService extends Service
{
    /**
     * 注册服务
     *
     * @return void
     */
    public function register()
    {
        // 绑定FieldMapper实例到容器
        $this->app->bind('field-mapper', function () {
            // 获取配置
            $config = $this->app->config->get('field_mapper', []);
            
            // 在ThinkPHP环境中，默认使用runtime目录
            if (isset($config['cache_type']) && $config['cache_type'] === 'file' && empty($config['file_path'])) {
                $config['file_path'] = App::getRuntimePath() . 'field-mapper.json';
            }
            
            // 处理Redis配置
            if (isset($config['cache_type']) && $config['cache_type'] === 'redis' && !isset($config['redis'])) {
                try {
                    // 检查Redis扩展是否可用
                    if (!class_exists('Redis')) {
                        // Redis扩展不可用，降级到文件缓存
                        $config['cache_type'] = 'file';
                        $config['file_path'] = App::getRuntimePath() . 'field-mapper.json';
                    } else {
                        // 尝试使用ThinkPHP的Redis连接
                        if (class_exists('think\facade\Cache') && $this->app->cache->getHandler() instanceof \think\cache\driver\Redis) {
                            try {
                                $redis = $this->app->cache->handler();
                                // 验证连接是否有效
                                if (method_exists($redis, 'ping')) {
                                    $redis->ping();
                                }
                                $config['redis'] = $redis;
                            } catch (\Exception $e) {
                                // ThinkPHP Redis连接失败，降级到文件缓存
                                $config['cache_type'] = 'file';
                                $config['file_path'] = App::getRuntimePath() . 'field-mapper.json';
                            }
                        } else {
                            // 尝试创建新的Redis实例
                            try {
                                $redis = new \Redis();
                                $redisConfig = $config['redis_config'] ?? [];
                                $redis->connect(
                                    $redisConfig['host'] ?? 'localhost',
                                    $redisConfig['port'] ?? 6379
                                );
                                if (!empty($redisConfig['password'])) {
                                    $redis->auth($redisConfig['password']);
                                }
                                if (isset($redisConfig['database']) && $redisConfig['database'] !== 0) {
                                    $redis->select($redisConfig['database']);
                                }
                                // 验证连接
                                $redis->ping();
                                $config['redis'] = $redis;
                            } catch (\Exception $e) {
                                // Redis连接失败，降级到文件缓存
                                $config['cache_type'] = 'file';
                                $config['file_path'] = App::getRuntimePath() . 'field-mapper.json';
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Redis连接失败，回退到文件缓存
                    $config['cache_type'] = 'file';
                    $config['file_path'] = App::getRuntimePath() . 'field-mapper.json';
                }
            }
            
            // 处理传统配置，适配老版本
            if (!isset($config['cache_type']) && isset($config['mapping_file'])) {
                $mappingFile = $config['mapping_file'];
                if (strpos($mappingFile, '/') !== 0 && strpos($mappingFile, '\\') !== 0) {
                    $mappingFile = $this->app->getRuntimePath() . $mappingFile;
                }
                $config['cache_type'] = 'file';
                $config['file_path'] = $mappingFile;
            }
            
            // 创建FieldMapper实例
            $mapper = new FieldMapper($config);
            
            return $mapper;
        });
        
        // 提供实例化别名
        $this->app->bind('\Flynn\FieldMapper\FieldMapper', function () {
            return $this->app->make('field-mapper');
        });
        
        // 安全地设置别名
        if (method_exists($this->app, 'alias')) {
            $this->app->alias('field-mapper', FieldMapper::class);
        } else {
            // 作为备选方案，直接绑定别名
            $this->app->bind('\Flynn\FieldMapper\FieldMapper', function () {
                return $this->app->make('field-mapper');
            });
        }
    }
    
    /**
     * 引导服务
     *
     * @return void
     */
    public function boot()
    {
        // 注册配置文件
        $this->registerConfigFile();
        
        // 如果配置了自动保存，注册应用关闭事件
        if ($this->app->config->get('field_mapper.auto_save', true)) {
            $this->app->event->listen('AppEnd', function () {
                $mapper = $this->app->make('field-mapper');
                // 使用saveToCache方法保存到配置的存储位置
                $mapper->saveToCache();
            });
        }
    }
    
    /**
     * 注册配置文件
     *
     * @return void
     */
    protected function registerConfigFile()
    {
        // 获取配置文件路径
        $configPath = __DIR__ . '/config/field_mapper.php';
        
        // 如果配置文件存在，加载它
        if (file_exists($configPath)) {
            $this->app->config->set(include $configPath, 'field_mapper');
        }
    }
}