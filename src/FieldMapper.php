<?php

namespace Flynn\FieldMapper;

use Flynn\FieldMapper\Cache\CacheInterface;
use Flynn\FieldMapper\Cache\FileCache;

/**
 * 字段映射器，用于HTTP请求字段转换，隐藏数据库真实字段名
 * 转换后的字段长度为3-6位，仅使用小写字母[a-z]
 */
class FieldMapper
{
    /**
     * 映射表，存储真实字段名到转换后字段名的映射关系
     *
     * @var array
     */
    protected $mappings = [];

    /**
     * 反向映射表，存储转换后字段名到真实字段名的映射关系
     *
     * @var array
     */
    protected $reverseMappings = [];

    /**
     * 已使用的转换后字段名
     *
     * @var array
     */
    protected $usedMappedFields = [];

    /**
     * 字符集，用于生成映射字段名
     *
     * @var array
     */
    protected $charset = [];
    
    /**
     * 缓存实例
     *
     * @var CacheInterface|null
     */
    protected $cache;
    
    /**
     * 缓存配置
     *
     * @var array
     */
    protected $cacheConfig = [];

    /**
     * FieldMapper构造函数
     *
     * @param array $config 配置选项
     */
    public function __construct(array $config = [])
    {
        // 默认配置
        $defaultConfig = [
            'cache_type' => 'file', // file 或 redis
            'file_path' => './field-mapper.json',
            'redis' => null, // Redis实例
            'redis_key_prefix' => 'field_mapper:',
            'redis_ttl' => 0,
            'auto_load' => true,
            'auto_save' => true
        ];
        
        // 合并配置
        $this->cacheConfig = array_merge($defaultConfig, $config);
        
        // 初始化字符集 [a-z]
        $this->charset = range('a', 'z');
        
        // 初始化缓存
        $this->initCache();
        
        // 自动加载映射关系
        if ($this->cacheConfig['auto_load'] && $this->cache) {
            $this->loadFromCache();
        }
    }
    
    /**
     * 初始化缓存实例
     * @throws \Exception 当Redis不可用时直接抛出异常
     */
    protected function initCache(): void
    {
        $cacheType = $this->cacheConfig['cache_type'];
        
        switch ($cacheType) {
            case 'redis':
                // 检查Redis扩展是否可用
                if (!class_exists('Redis')) {
                    // Redis扩展不可用，直接抛出异常
                    throw new \Exception('Redis extension is not available');
                }
                
                $redis = $this->cacheConfig['redis'];
                if ($redis instanceof \Redis) {
                    // 延迟加载RedisCache类
                    require_once __DIR__ . '/Cache/RedisCache.php';
                    
                    // 验证Redis连接是否有效
                    try {
                        $redis->ping();
                        $this->cache = new \Flynn\FieldMapper\Cache\RedisCache(
                            $redis,
                            $this->cacheConfig['redis_key_prefix'],
                            $this->cacheConfig['redis_ttl']
                        );
                    } catch (\Exception $e) {
                        // Redis连接失败，直接抛出异常
                        throw new \Exception('Redis connection failed: ' . $e->getMessage(), 0, $e);
                    }
                } else {
                    // Redis实例不存在，直接抛出异常
                    throw new \Exception('Redis instance is not provided');
                }
                break;
                
            case 'file':
            default:
                // 延迟加载FileCache类
                require_once __DIR__ . '/Cache/FileCache.php';
                $this->cache = new FileCache($this->cacheConfig['file_path']);
                break;
        }
    }
    
    /**
     * 从缓存加载映射关系
     *
     * @return bool 是否加载成功
     */
    public function loadFromCache(): bool
    {
        if (!$this->cache) {
            return false;
        }
        
        $data = $this->cache->load();
        
        if ($data && isset($data['mappings']) && is_array($data['mappings'])) {
            foreach ($data['mappings'] as $realField => $mappedField) {
                $this->mappings[$realField] = $mappedField;
                $this->reverseMappings[$mappedField] = $realField;
                $this->usedMappedFields[$mappedField] = true;
            }
            return true;
        }
        
        return false;
    }
    
    /**
     * 保存映射关系到缓存
     *
     * @return bool 是否保存成功
     */
    public function saveToCache(): bool
    {
        if (!$this->cache) {
            return false;
        }
        
        $data = [
            'mappings' => $this->mappings,
            'timestamp' => time()
        ];
        
        return $this->cache->save($data);
    }

    /**
     * 将真实字段名映射为安全字段名
     *
     * @param string $realField 真实字段名
     * @return string 映射后的安全字段名
     */
    public function mapField(string $realField): string
    {
        // 检查是否已有映射关系
        if (isset($this->mappings[$realField])) {
            return $this->mappings[$realField];
        }

        // 生成新的映射字段名
        $mappedField = $this->generateUniqueMappedField();

        // 保存映射关系
        $this->mappings[$realField] = $mappedField;
        $this->reverseMappings[$mappedField] = $realField;
        $this->usedMappedFields[$mappedField] = true;

        return $mappedField;
    }

    /**
     * 将安全字段名反向映射为真实字段名
     *
     * @param string $mappedField 映射后的安全字段名
     * @return string|null 真实字段名，如果找不到映射关系则返回null
     */
    public function reverseMapField(string $mappedField): ?string
    {
        return $this->reverseMappings[$mappedField] ?? null;
    }

    /**
     * 映射数组中的所有字段名
     *
     * @param array $data 需要映射的数组
     * @return array 映射后的数组
     */
    public function mapArray(array $data): array
    {
        // 处理ThinkPHP模型数据对象
        if ($data instanceof \stdClass) {
            $data = (array) $data;
        }

        $mappedData = [];

        foreach ($data as $key => $value) {
            $mappedKey = $this->mapField($key);
            
            // 如果值是数组，递归映射
            if (is_array($value)) {
                $mappedData[$mappedKey] = $this->mapArray($value);
            } elseif ($value instanceof \stdClass) {
                $mappedData[$mappedKey] = $this->mapArray((array) $value);
            } else {
                $mappedData[$mappedKey] = $value;
            }
        }

        return $mappedData;
    }

    /**
     * 反向映射数组中的所有字段名
     *
     * @param array $mappedData 已映射的数组
     * @return array 反向映射后的数组
     */
    public function reverseMapArray(array $mappedData): array
    {
        // 处理ThinkPHP模型数据对象
        if ($mappedData instanceof \stdClass) {
            $mappedData = (array) $mappedData;
        }

        $realData = [];

        foreach ($mappedData as $key => $value) {
            $realKey = $this->reverseMapField($key);
            
            if ($realKey === null) {
                // 如果找不到映射关系，保留原键名
                $realKey = $key;
            }
            
            // 如果值是数组，递归反向映射
            if (is_array($value)) {
                $realData[$realKey] = $this->reverseMapArray($value);
            } elseif ($value instanceof \stdClass) {
                $realData[$realKey] = $this->reverseMapArray((array) $value);
            } else {
                $realData[$realKey] = $value;
            }
        }

        return $realData;
    }

    /**
     * 生成唯一的映射字段名
     *
     * @return string 唯一的映射字段名（仅包含小写字母）
     */
    protected function generateUniqueMappedField(): string
    {
        $maxLength = 6;
        $minLength = 3;
        
        do {
            $length = mt_rand($minLength, $maxLength); // 生成3-6位长度的字段名
            $mappedField = $this->generateRandomString($length);
            
            // 确保字段名只包含小写字母
            $mappedField = preg_replace('/[^a-z]/', '', $mappedField);
            
            // 如果过滤后长度不足，补充小写字母
            while (strlen($mappedField) < $minLength) {
                $mappedField .= $this->charset[mt_rand(0, count($this->charset) - 1)];
            }
            
            // 如果过长，截取到最大长度
            if (strlen($mappedField) > $maxLength) {
                $mappedField = substr($mappedField, 0, $maxLength);
            }
            
        } while (isset($this->usedMappedFields[$mappedField]) || !$this->isValidFieldName($mappedField));

        return $mappedField;
    }

    /**
     * 生成指定长度的随机字符串
     *
     * @param int $length 字符串长度
     * @return string 随机字符串（仅包含小写字母）
     */
    protected function generateRandomString(int $length): string
    {
        $result = '';
        $charsetLength = count($this->charset);
        
        for ($i = 0; $i < $length; $i++) {
            // 由于字符集只包含小写字母，直接随机选择
            $result .= $this->charset[mt_rand(0, $charsetLength - 1)];
        }
        
        return $result;
    }

    /**
     * 验证字段名是否有效
     *
     * @param string $fieldName 字段名
     * @return bool 是否有效
     */
    protected function isValidFieldName(string $fieldName): bool
    {
        // 检查长度
        if (strlen($fieldName) < 3 || strlen($fieldName) > 6) {
            return false;
        }
        
        // 检查字符集（仅允许小写字母）
        if (!preg_match('/^[a-z]{3,6}$/', $fieldName)) {
            return false;
        }
        
        return true;
    }

    /**
     * 从JSON文件加载映射表（兼容旧版本）
     *
     * @param string $filePath JSON文件路径
     * @return bool 是否加载成功
     */
    public function loadMappingsFromJson(string $filePath): bool
    {
        // 延迟加载FileCache类
        require_once __DIR__ . '/Cache/FileCache.php';
        $fileCache = new FileCache($filePath);
        
        $data = $fileCache->load();
        
        if ($data && isset($data['mappings']) && is_array($data['mappings'])) {
            foreach ($data['mappings'] as $realField => $mappedField) {
                $this->mappings[$realField] = $mappedField;
                $this->reverseMappings[$mappedField] = $realField;
                $this->usedMappedFields[$mappedField] = true;
            }
            return true;
        }
        
        return false;
    }

    /**
     * 将映射表保存到JSON文件（兼容旧版本）
     *
     * @param string $filePath JSON文件路径
     * @return bool 是否保存成功
     */
    public function saveMappingsToJson(string $filePath): bool
    {
        // 延迟加载FileCache类
        require_once __DIR__ . '/Cache/FileCache.php';
        $fileCache = new FileCache($filePath);
        
        $data = [
            'mappings' => $this->mappings,
            'timestamp' => time()
        ];
        
        return $fileCache->save($data);
    }
    
    /**
     * 获取缓存实例
     *
     * @return CacheInterface|null
     */
    public function getCache(): ?CacheInterface
    {
        return $this->cache;
    }
    
    /**
     * 设置缓存实例
     *
     * @param CacheInterface $cache
     * @return $this
     */
    public function setCache(CacheInterface $cache): self
    {
        $this->cache = $cache;
        $this->cacheConfig['cache_type'] = 'custom';
        return $this;
    }
    
    /**
     * 获取缓存配置
     *
     * @return array
     */
    public function getCacheConfig(): array
    {
        return $this->cacheConfig;
    }

    /**
     * 获取当前映射表
     *
     * @return array 映射表
     */
    public function getMappings(): array
    {
        return $this->mappings;
    }

    /**
     * 获取所有反向映射关系
     *
     * @return array 反向映射关系数组
     */
    public function getReverseMappings(): array
    {
        return $this->reverseMappings;
    }

    /**
     * 清除所有映射关系
     */
    public function clearMappings(): void
    {
        $this->mappings = [];
        $this->reverseMappings = [];
        $this->usedMappedFields = [];
    }

    /**
     * 处理ThinkPHP查询结果集
     *
     * @param mixed $resultSet 查询结果集（数组或集合对象）
     * @return array 映射后的结果集
     */
    public function processResultSet($resultSet): array
    {
        // 处理单个对象
        if ($resultSet instanceof \stdClass) {
            return $this->mapArray((array) $resultSet);
        }

        // 处理数组
        if (is_array($resultSet)) {
            // 检查是否是二维数组（多条记录）
            if (!empty($resultSet) && (is_array(current($resultSet)) || current($resultSet) instanceof \stdClass)) {
                $mappedResults = [];
                foreach ($resultSet as $row) {
                    if ($row instanceof \stdClass) {
                        $mappedResults[] = $this->mapArray((array) $row);
                    } else {
                        $mappedResults[] = $this->mapArray($row);
                    }
                }
                return $mappedResults;
            }
            // 一维数组（单条记录）
            return $this->mapArray($resultSet);
        }

        // 处理其他类型，返回空数组
        return [];
    }
}