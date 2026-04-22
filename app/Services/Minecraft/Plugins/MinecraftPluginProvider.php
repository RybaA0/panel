<?php

namespace Pterodactyl\Services\Minecraft\Plugins;

enum MinecraftPluginProvider: string
{
    case SpigotMC = 'spigotmc';
    case CurseForge = 'curseforge';
    case Hangar = 'hangar';
    case Modrinth = 'modrinth';
}