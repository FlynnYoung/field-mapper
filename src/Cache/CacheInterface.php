<?php

namespace Flynn\FieldMapper\Cache;

/**
 * 缓存接口，定义缓存操作方法
 */
interface CacheInterface
{
    /**
     * 加载映射关系
     *
     * @return array|null 映射数据数组，如果加载失败返回null
     */
    public function load(): ?array;
    
    /**
     * 保存映射关系
     *
     * @param array $data 映射数据数组
     * @return bool 是否保存成功
     */
    public function save(array $data): bool;
}