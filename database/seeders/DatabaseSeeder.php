<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $categories = [
            'Eletrônicos', 'Celulares', 'Smartphones', 'Tablets', 'Notebooks',
            'Computadores', 'Monitores', 'Impressoras', 'Acessórios para Computadores',
            'Componentes de Computador', 'Placas de Vídeo', 'Processadores', 'Memórias RAM',
            'Discos SSD', 'Discos Rígidos', 'Gabinetes', 'Fontes de Alimentação',
            'Roteadores', 'Cabos e Adaptadores', 'Fones de Ouvido', 'Caixas de Som',
            'Televisores', 'Projetores', 'Câmeras', 'Drones', 'Consoles de Jogos',
            'Jogos', 'Controles para Jogos', 'Acessórios Gamer', 'Relógios Inteligentes',
            'Casa Inteligente', 'Livros', 'Material Escolar', 'Papelaria', 'Escritório',
            'Móveis para Escritório', 'Cadeiras', 'Mesas', 'Organizadores', 'Mochilas',
            'Malas e Viagem', 'Roupas Femininas', 'Roupas Masculinas', 'Roupas Infantis',
            'Moda Esportiva', 'Calçados Femininos', 'Calçados Masculinos', 'Calçados Infantis',
            'Tênis', 'Sandálias', 'Botas', 'Chinelos', 'Bolsas', 'Carteiras',
            'Mochilas de Moda', 'Acessórios de Moda', 'Joias', 'Bijuterias', 'Relógios',
            'Óculos de Sol', 'Cintos', 'Chapéus e Bonés', 'Moda Praia', 'Lingerie',
            'Roupas de Dormir', 'Perfumes', 'Maquiagem', 'Cuidados com a Pele',
            'Cuidados com os Cabelos', 'Higiene Pessoal', 'Barbearia', 'Manicure e Pedicure',
            'Cosméticos Naturais', 'Acessórios de Beleza', 'Móveis', 'Sofás', 'Poltronas',
            'Mesas de Jantar', 'Cadeiras de Jantar', 'Camas', 'Colchões', 'Guarda-Roupas',
            'Estantes', 'Armários', 'Decoração', 'Quadros', 'Espelhos', 'Tapetes',
            'Cortinas', 'Almofadas', 'Iluminação', 'Lustres', 'Luminárias', 'Vasos',
            'Jardim', 'Ferramentas de Jardinagem', 'Plantas', 'Sementes', 'Churrasco',
            'Cozinha', 'Eletrodomésticos', 'Geladeiras', 'Fogões', 'Micro-ondas',
            'Liquidificadores', 'Batedeiras', 'Cafeteiras', 'Air Fryers', 'Panelas',
            'Frigideiras', 'Utensílios de Cozinha', 'Louças', 'Talheres', 'Copos e Taças',
            'Potes e Organizadores', 'Mesa Posta', 'Banheiro', 'Cama e Banho', 'Toalhas',
            'Produtos de Limpeza', 'Lavanderia', 'Aspiradores de Pó', 'Ventiladores',
            'Ar-Condicionado', 'Purificadores de Ar', 'Bebês', 'Móveis para Bebês',
            'Carrinhos de Bebê', 'Cadeirinhas para Automóvel', 'Roupas para Bebês',
            'Fraldas', 'Alimentação Infantil', 'Brinquedos para Bebês', 'Brinquedos',
            'Jogos de Tabuleiro', 'Quebra-Cabeças', 'Bonecas', 'Bonecos de Ação',
            'Carrinhos e Veículos', 'Brinquedos Educativos', 'Pelúcias', 'Bicicletas',
            'Patinetes', 'Skates', 'Esportes', 'Academia', 'Corrida', 'Futebol',
            'Basquete', 'Vôlei', 'Tênis de Mesa', 'Artes Marciais', 'Ciclismo', 'Pesca',
            'Camping', 'Caminhada', 'Natação', 'Yoga e Pilates', 'Instrumentos Musicais',
            'Violões', 'Teclados Musicais', 'Baterias e Percussão', 'Áudio Profissional',
            'Automóveis', 'Motocicletas', 'Peças Automotivas', 'Pneus', 'Acessórios Automotivos',
            'Ferramentas', 'Ferramentas Elétricas', 'Ferramentas Manuais', 'Materiais de Construção',
            'Pintura', 'Elétrica', 'Hidráulica', 'Segurança Residencial', 'Pet Shop',
            'Cães', 'Gatos', 'Aquarismo', 'Pássaros', 'Ração para Animais', 'Acessórios para Pets',
            'Saúde', 'Fitness e Suplementos', 'Vitaminas', 'Equipamentos Médicos', 'Óticas',
            'Alimentos', 'Bebidas', 'Cafés', 'Chás', 'Doces e Chocolates', 'Mercearia',
            'Produtos Orgânicos', 'Artesanato', 'Presentes', 'Festas', 'Instrumentos de Medição',
            'Serviços de Consultoria', 'Serviços de Manutenção', 'Serviços de Design',
            'Serviços de Fotografia', 'Serviços de Transporte', 'Cursos Online', 'Eventos',
        ];

        $serviceCategories = [
            'Serviços de Consultoria',
            'Serviços de Manutenção',
            'Serviços de Design',
            'Serviços de Fotografia',
            'Serviços de Transporte',
            'Cursos Online',
            'Eventos',
        ];

        $testServiceCategories = array_map(
            fn (int $number): string => "Serviço de Teste {$number}",
            range(1, 200)
        );

        $categories = array_merge($categories, $testServiceCategories);
        $serviceCategories = array_merge($serviceCategories, $testServiceCategories);

        $now = now();
        DB::table('categories')->insertOrIgnore(
            array_map(fn (string $nome): array => [
                'nome' => $nome,
                'type' => in_array($nome, $serviceCategories, true) ? 'service' : 'product',
                'created_at' => $now,
                'updated_at' => $now,
            ], $categories)
        );

        DB::table('categories')
            ->whereIn('nome', $serviceCategories)
            ->update(['type' => 'service']);

        User::firstOrCreate([
            'email' => 'test@example.com',
        ], [
            'name' => 'Test User',
        ]);
    }
}
