<?php
declare(strict_types=1);

/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: http://www.madong.tech
 */

namespace app\command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use ReflectionClass;
use ReflectionMethod;

/**
 * 检查 platformapi 控制器完整性
 * 使用方法：php webman madong-check:platformapi
 *
 * @author Mr.April
 * @since 1.0.0
 */
#[AsCommand(
    name: 'madong-check:platformapi',
    description: 'Check platformapi controller integrity and common issues',
    hidden: false
)]
class CheckPlatformApiCommand extends BaseCommand
{
    /**
     * 执行的命令
     */
    public function __invoke(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('PlatformAPI Controller Integrity Checker');

        $basePath = app_path();
        $controllerPath = $basePath . DIRECTORY_SEPARATOR . 'platformapi' . DIRECTORY_SEPARATOR . 'controller';

        if (!is_dir($controllerPath)) {
            $io->warning('platformapi controller directory not found.');
            return Command::SUCCESS;
        }

        $files = glob($controllerPath . '/*.php');
        if (empty($files)) {
            $io->info('No controllers found in platformapi.');
            return Command::SUCCESS;
        }

        $issues = [];
        $warnings = [];

        foreach ($files as $file) {
            $filename = basename($file);
            $className = pathinfo($filename, PATHINFO_FILENAME);
            
            // 加载类
            $class = $this->loadControllerClass($file, $className);
            if (!$class) {
                $io->warning("Cannot load controller: {$className}");
                continue;
            }

            $io->section("Checking: {$className}");

            // 检查方法签名
            $this->checkMethodSignatures($class, $className, $io, $issues, $warnings);
            
            // 检查依赖服务是否存在
            $this->checkDependencies($class, $className, $io, $issues);
        }

        // 输出结果
        $io->newLine();
        if (!empty($issues)) {
            $io->error('Critical Issues Found:');
            foreach ($issues as $issue) {
                $io->text("  ✗ [{$issue['file']}] Line {$issue['line']}: {$issue['message']}");
            }
        }

        if (!empty($warnings)) {
            $io->warning('Warnings:');
            foreach ($warnings as $warning) {
                $io->text("  ⚠ [{$warning['file']}] Line {$warning['line']}: {$warning['message']}");
            }
        }

        if (empty($issues) && empty($warnings)) {
            $io->success('All checks passed! No issues found.');
        }

        $io->newLine();
        $io->info('Check Summary:');
        $io->text("  - Controllers checked: " . count($files));
        $io->text("  - Critical issues: " . count($issues));
        $io->text("  - Warnings: " . count($warnings));

        return empty($issues) ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * 加载控制器类
     */
    protected function loadControllerClass(string $file, string $className): ?string
    {
        require_once $file;
        return "app\\platformapi\\controller\\{$className}";
    }

    /**
     * 检查方法签名
     */
    protected function checkMethodSignatures(
        string $class,
        string $className,
        SymfonyStyle $io,
        array &$issues,
        array &$warnings
    ): void {
        $reflection = new ReflectionClass($class);
        $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);

        foreach ($methods as $method) {
            if ($method->getDeclaringClass()->getName() !== $class) {
                continue; // 跳过继承的方法
            }

            $methodName = $method->getName();
            if (strpos($methodName, '__') === 0) {
                continue; // 跳过构造方法等
            }

            $params = $method->getParameters();
            $paramNames = array_map(function ($p) {
                return $p->getName();
            }, $params);

            // 检查方法体中是否引用了未声明的参数
            $startLine = $method->getStartLine();
            $endLine = $method->getEndLine();
            $fileName = $method->getFileName();
            
            if ($fileName && file_exists($fileName)) {
                $lines = file($fileName);
                $methodBody = implode('', array_slice($lines, $startLine - 1, $endLine - $startLine + 1));
                
                // 简单检查：方法体中是否使用了 $request 但方法签名中没有
                if (strpos($methodBody, '$request') !== false && !in_array('request', $paramNames)) {
                    // 检查是否是继承的方法使用
                    if ($methodName === 'check') {
                        $issues[] = [
                            'file' => $className,
                            'line' => $startLine,
                            'message' => "Method '{$methodName}' uses \$request but doesn't have it as parameter",
                        ];
                        $io->text("  ✗ Missing \$request parameter in {$methodName}()");
                    }
                }

                // 检查返回值类型声明
                $returnType = $method->getReturnType();
                if (!$returnType) {
                    $warnings[] = [
                        'file' => $className,
                        'line' => $startLine,
                        'message' => "Method '{$methodName}' has no return type hint",
                    ];
                }
            }
        }
    }

    /**
     * 检查依赖服务
     */
    protected function checkDependencies(
        string $class,
        string $className,
        SymfonyStyle $io,
        array &$issues
    ): void {
        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();
        
        if (!$constructor) {
            return;
        }

        $params = $constructor->getParameters();
        foreach ($params as $param) {
            $type = $param->getType();
            if ($type && !$type->isBuiltin()) {
                $typeName = $type->getName();
                
                // 尝试加载类
                if (!class_exists($typeName)) {
                    $issues[] = [
                        'file' => $className,
                        'line' => $constructor->getStartLine(),
                        'message' => "Dependency class '{$typeName}' not found",
                    ];
                    $io->text("  ✗ Missing dependency: {$typeName}");
                }
            }
        }
    }
}
