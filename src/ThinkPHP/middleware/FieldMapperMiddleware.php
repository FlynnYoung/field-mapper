<?php

namespace Flynn\FieldMapper\ThinkPHP\middleware;

use think\App;
use think\Request;
use think\Response;

/**
 * ThinkPHP中间件，用于自动处理请求和响应的数据映射
 */
class FieldMapperMiddleware
{
    /**
     * @var App
     */
    protected $app;
    
    /**
     * 构造函数
     *
     * @param App $app 应用实例
     */
    public function __construct(App $app)
    {
        $this->app = $app;
    }
    
    /**
     * 处理请求
     *
     * @param Request $request 请求对象
     * @param \Closure $next 回调函数
     * @return Response 响应对象
     */
    public function handle(Request $request, \Closure $next)
    {
        // 获取FieldMapper实例
        $mapper = $this->app->make('field-mapper');
        
        // 处理请求数据，反向映射（安全字段→真实字段）
        $this->processRequestData($request, $mapper);
        
        // 执行后续操作
        $response = $next($request);
        
        // 处理响应数据，正向映射（真实字段→安全字段）
        $this->processResponseData($response, $mapper);
        
        return $response;
    }
    
    /**
     * 处理请求数据
     *
     * @param Request $request 请求对象
     * @param mixed $mapper FieldMapper实例
     */
    protected function processRequestData(Request $request, $mapper)
    {
        // 获取所有请求数据
        $data = $request->param();
        
        if (!empty($data)) {
            // 反向映射请求数据（将安全字段名转换为真实字段名）
            $realData = $mapper->reverseMapArray($data);
            
            // 替换请求数据
            foreach ($realData as $key => $value) {
                $request->post($key, $value);
                $request->put($key, $value);
            }
        }
        
        // 处理JSON请求体
        if ($request->isJson()) {
            // 在ThinkPHP8中，通过param方法可以获取所有参数，包括JSON
            $jsonData = $request->param();
            if (!empty($jsonData)) {
                $realJsonData = $mapper->reverseMapArray($jsonData);
                
                // 在ThinkPHP8中，通过input方法设置参数
                foreach ($realJsonData as $key => $value) {
                    $request->input($key, $value);
                }
            }
        }
    }
    
    /**
     * 处理响应数据
     *
     * @param Response $response 响应对象
     * @param mixed $mapper FieldMapper实例
     */
    protected function processResponseData(Response $response, $mapper)
    {
        // 获取响应内容类型
        $contentType = $response->getHeader('Content-Type')[0] ?? '';
        
        // 只处理JSON响应
        if (strpos($contentType, 'application/json') !== false) {
            // 获取响应数据
            $data = $response->getData();
            
            if (is_array($data)) {
                // 正向映射响应数据（将真实字段名转换为安全字段名）
                $mappedData = $mapper->mapArray($data);
                
                // 设置映射后的响应数据
                $response->data(json_encode($mappedData, JSON_UNESCAPED_UNICODE));
            }
        }
    }
}