<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-user', description: 'Crée un utilisateur')]
class CreateUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Email')
            ->addArgument('password', InputArgument::REQUIRED, 'Mot de passe')
            ->addArgument('role', InputArgument::REQUIRED, 'ROLE_ADMIN ou ROLE_RECEPTIONNISTE');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $role = (string) $input->getArgument('role');

        if (!in_array($role, ['ROLE_ADMIN', 'ROLE_RECEPTIONNISTE'], true)) {
            $output->writeln('Rôle invalide : utilisez ROLE_ADMIN ou ROLE_RECEPTIONNISTE.');

            return Command::FAILURE;
        }

        $user = new User();
        $user->setEmail((string) $input->getArgument('email'));
        $user->setRoles([$role]);
        $user->setPassword($this->hasher->hashPassword($user, (string) $input->getArgument('password')));

        $this->em->persist($user);
        $this->em->flush();

        $output->writeln('Utilisateur créé : ' . $user->getEmail() . ' (' . $role . ')');

        return Command::SUCCESS;
    }
}