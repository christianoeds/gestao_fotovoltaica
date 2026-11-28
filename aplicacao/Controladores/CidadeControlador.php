<?php

/**
 * Controlador das cidades (CRUD da tabela "cidade").
 *
 * URL: index.php?pagina=cidades&acao=...
 *   index → lista as cidades
 *   criar → mostra o formulário para cadastrar uma cidade nova
 */
class CidadeControlador extends Controlador
{
    /**
     * Lista todas as cidades.
     */
    public function index(): void
    {
        // 1. Pede os dados ao modelo.
        $cidades = Cidade::listar();

        // 2. Entrega os dados para a visão mostrar.
        $this->renderizar('cidades/index', [
            'titulo'  => 'Cidades',
            'cidades' => $cidades,
        ]);
    }

    /**
     * Mostra o formulário vazio para cadastrar uma cidade nova.
     * O formulário envia os dados para a ação "salvar".
     */
    public function criar(): void
    {
        $this->renderizar('cidades/formulario', [
            'titulo' => 'Nova cidade',
            'cidade' => [],
            'erro'   => null,
        ]);
    }
}
