<?php

namespace Flynn\FieldMapper\Cache;

/**
 * 文件缓存实现，使用JSON文件存储映射关系
 */
class FileCache implements CacheInterface
{
    /**
     * 文件路径
     *
     * @var string
     */
    protected $filePath;
    
    /**
     * FileCache构造函数
     *
     * @param string $filePath JSON文件路径
     */
    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
    }
    
    /**
     * {@inheritDoc}
     */
    public function load(): ?array
    {
        if (!file_exists($this->filePath)) {
            return null;
        }
        
        $data = json_decode(file_get_contents($this->filePath), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }
        
        return $data;
    }
    
    /**
     * {@inheritDoc}
     */
    public function save(array $data): bool
    {
        // 确保目录存在
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                return false;
            }
        }
        
        return file_put_contents($this->filePath, json_encode($data, JSON_PRETTY_PRINT)) !== false;
    }
    
    /**
     * 获取文件路径
     *
     * @return string
     */
    public function getFilePath(): string
    {
        return $this->filePath;
    }
}