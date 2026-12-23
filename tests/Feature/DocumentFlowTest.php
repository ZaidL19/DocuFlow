<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@docuflow.com',
            'password' => bcrypt('Secret123*'),
            'role' => 'Administrador',
        ]);

        $response = $this->actingAs($user)->get('/');
        $response->assertStatus(200);
        $response->assertSee('Panel de Control Documental');
    }

    public function test_operator_cannot_delete_documents(): void
    {
        $operator = User::create([
            'name' => 'Operator',
            'email' => 'operator-test@docuflow.com',
            'password' => bcrypt('Secret123*'),
            'role' => 'Operador',
        ]);
        $category = DocumentCategory::create([
            'name' => 'Prueba',
            'description' => 'Categoria de prueba',
        ]);
        $document = Document::create([
            'user_id' => $operator->id,
            'category_id' => $category->id,
            'documentCode' => 'OF-TEST-001',
            'documentType' => 'Oficio',
            'subject' => 'Prueba',
            'sender' => 'UNS',
            'recipient' => 'Area',
            'issueDate' => '2026-01-01',
            'status' => 'validado',
            'filePath' => 'documents/test.pdf',
            'originalFileName' => 'test.pdf',
        ]);

        $this->actingAs($operator)
            ->delete(route('documents.destroy', $document))
            ->assertForbidden();
    }

    public function test_api_returns_only_validated_documents(): void
    {
        putenv('DOCUFLOW_API_TOKEN=test-api-token');
        $_ENV['DOCUFLOW_API_TOKEN'] = 'test-api-token';
        $_SERVER['DOCUFLOW_API_TOKEN'] = 'test-api-token';
        $user = User::create([
            'name' => 'API User',
            'email' => 'api-test@docuflow.com',
            'password' => bcrypt('Secret123*'),
            'role' => 'Administrador',
        ]);
        $category = DocumentCategory::create([
            'name' => 'API',
            'description' => 'Categoria API',
        ]);
        Document::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'documentCode' => 'RES-API-001',
            'documentType' => 'Resolucion',
            'subject' => 'Documento validado',
            'sender' => 'UNS',
            'recipient' => 'Usuario',
            'issueDate' => '2026-01-01',
            'status' => 'validado',
            'filePath' => 'documents/api.pdf',
            'originalFileName' => 'api.pdf',
        ]);

        $this->actingAs($user)
            ->withHeader('X-API-TOKEN', 'test-api-token')
            ->getJson('/api/v1/documents')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.documentCode', 'RES-API-001');
    }

    public function test_api_requires_valid_token(): void
    {
        putenv('DOCUFLOW_API_TOKEN=other-api-token');
        $_ENV['DOCUFLOW_API_TOKEN'] = 'other-api-token';
        $_SERVER['DOCUFLOW_API_TOKEN'] = 'other-api-token';

        $this->withHeader('X-API-TOKEN', 'wrong-token')
            ->getJson('/api/v1/documents')
            ->assertUnauthorized();
    }

    public function test_repository_keyword_search_remains_available_as_fallback(): void
    {
        $operator = User::create([
            'name' => 'Search Operator',
            'email' => 'search-test@docuflow.com',
            'password' => bcrypt('Secret123*'),
            'role' => 'Operador',
        ]);
        $category = DocumentCategory::create([
            'name' => 'Búsqueda',
            'description' => 'Categoría de prueba',
        ]);
        Document::create([
            'user_id' => $operator->id,
            'category_id' => $category->id,
            'documentCode' => 'OFICIO-BUSQUEDA-001',
            'documentType' => 'Oficio',
            'subject' => 'Solicitud presupuestal especial',
            'sender' => 'Recursos Humanos',
            'recipient' => 'Planeamiento',
            'issueDate' => '2026-02-02',
            'status' => 'validado',
            'filePath' => 'documents/search.pdf',
            'originalFileName' => 'search.pdf',
        ]);

        $this->actingAs($operator)
            ->get(route('documents.index', ['q' => 'presupuestal']))
            ->assertOk()
            ->assertSee('OFICIO-BUSQUEDA-001');
    }

    public function test_audit_export_is_admin_only(): void
    {
        $operator = User::create([
            'name' => 'Audit Operator',
            'email' => 'audit-test@docuflow.com',
            'password' => bcrypt('Secret123*'),
            'role' => 'Operador',
        ]);

        $this->actingAs($operator)
            ->get(route('audit.export'))
            ->assertForbidden();
    }
}
