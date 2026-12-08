<?php
/**
 * PhpIniSetter. Copyright (c) 2016 Felix Sandström. MIT license.
 */

declare(strict_types=1);

namespace PhpIniSetter;

use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class PhpIniSetter extends Command
{
    protected function configure(): void
    {
        $this
            ->setName('phpIni:set')
            ->setDescription('Set a php.ini directive')
            ->addArgument('configKey', InputArgument::REQUIRED, 'The key of the setting to be changed')
            ->addArgument('configValue', InputArgument::REQUIRED, 'The value to change the setting to')
            ->addOption('file', null, InputOption::VALUE_REQUIRED, 'Use this php.ini file instead of the loaded one.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $file = $input->getOption('file') ?? php_ini_loaded_file();
        if (!is_string($file) || $file === '') {
            $output->writeln('<error>No php.ini file was specified or loaded.</error>');
            return Command::FAILURE;
        }
        try {
            (new IniFileEditor())->update($file, $input->getArgument('configKey'), $input->getArgument('configValue'));
        } catch (InvalidArgumentException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');
            return Command::INVALID;
        } catch (RuntimeException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');
            return Command::FAILURE;
        }
        $output->writeln('<info>The php.ini file has been updated</info>');
        return Command::SUCCESS;
    }
}
