<?php

namespace App\Tests;

use PHPUnit\Framework\TestCase;

class ForumTest extends TestCase
{
    public function testTitreForum()
    {
        $titre = "Discussion sur Java"; 
        
        // On vérifie que le titre contient bien du texte
        $this->assertNotEmpty($titre);
        
        // On vérifie que le titre est bien celui attendu
        $this->assertEquals("Discussion sur Java", $titre);
    }
}