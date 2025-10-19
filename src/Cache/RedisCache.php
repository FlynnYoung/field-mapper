<?php

namespace Flynn\FieldMapper\Cache;

use Flynn\FieldMapper\Cache\CacheInterface;

/**
 * Redis缓存实现，使用Redis存储映射关系
 * 注意：需要在composer.json中添加Redis扩展依赖
 */
class RedisCache implements CacheInterface
{
    /**
     * Redis实例
     *
     * @var \Redis
     */
    protected $redis;
    
    /**
     * 缓存键名前缀
     *
     * @var string
     */
    protected $keyPrefix;
    
    /**
     * 过期时间（秒）
     *
     * @var int
     */
    protected $ttl;
    
    /**
     * RedisCache构造函数
     *
     * @param RedisClass $redis Redis实例
     * @param string $keyPrefix 键名前缀
     * @param int $ttl 过期时间（秒），默认0表示永不过期
     */
    public function __construct(\Redis $redis, string $keyPrefix = 'field_mapper:', int $ttl = 0)
    {
        $this->redis = $redis;
        $this->keyPrefix = $keyPrefix;
        $this->ttl = $ttl;
    }
    
    /**
     * {@inheritDoc}
     */
    public function load(): ?array
    {
        $data = $this->redis->get($this->getKey());
        
        if ($data === false) {
            return null;
        }
        
        $decodedData = json_decode($data, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }
        
        return $decodedData;
    }
    
    /**
     * {@inheritDoc}
     */
    public function save(array $data): bool
    {
        $encodedData = json_encode($data);
        
        if ($encodedData === false) {
            return false;
        }
        
        if ($this->ttl > 0) {
            return $this->redis->setex($this->getKey(), $this->ttl, $encodedData) === true;
        }
        
        return $this->redis->set($this->getKey(), $encodedData) === true;
    }
    
    /**
     * 获取完整的缓存键名
     *
     * @return string
     */
    protected function getKey(): string
    {
        return $this->keyPrefix . 'mappings';
    }
    
    /**
     * 获取Redis实例
     *
     * @return \Redis
     */
    public function getRedis(): \Redis
    {
        return $this->redis;
    }
    
    /**
     * 获取过期时间
     *
     * @return int
     */
    public function getTtl(): int
    {
        return $this->ttl;
    }
}