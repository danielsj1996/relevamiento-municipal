<?php

namespace Tests\Feature;

use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Localidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_manage_catalogs_without_deleting_history(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRADOR]);

        $this->actingAs($admin)
            ->post('/admin/catalogos/localidades', ['nombre' => 'Localidad nueva'])
            ->assertRedirect('/admin/catalogos');
        $localidad = Localidad::where('nombre', 'Localidad nueva')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/catalogos/barrios', [
                'localidad_id' => $localidad->id,
                'nombre' => 'Barrio nuevo',
            ])
            ->assertRedirect('/admin/catalogos');
        $barrio = Barrio::where('nombre', 'Barrio nuevo')->firstOrFail();

        $this->actingAs($admin)
            ->patch('/admin/catalogos/barrios/'.$barrio->id.'/estado')
            ->assertRedirect('/admin/catalogos');
        $this->assertDatabaseHas('barrios', [
            'id' => $barrio->id,
            'activo' => false,
        ]);

        $this->actingAs($admin)
            ->post('/admin/catalogos/categorias', [
                'nombre' => 'Categoría nueva',
                'descripcion' => 'Descripción de prueba',
            ])
            ->assertRedirect('/admin/catalogos');
        $categoria = Categoria::where('nombre', 'Categoría nueva')->firstOrFail();

        $this->actingAs($admin)
            ->patch('/admin/catalogos/categorias/'.$categoria->id.'/estado')
            ->assertRedirect('/admin/catalogos');
        $this->assertDatabaseHas('categorias', [
            'id' => $categoria->id,
            'activa' => false,
        ]);
    }

    public function test_only_administrators_can_manage_catalogs(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERADOR]);

        $this->actingAs($operator)
            ->get('/admin/catalogos')
            ->assertForbidden();
    }
}
