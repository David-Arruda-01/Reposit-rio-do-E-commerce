<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Service;
use App\Models\Category;
use App\Services\SellerService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SellerController extends Controller
{
    protected SellerService $sellerService;


    /*
    |--------------------------------------------------------------------------
    | Construtor
    |--------------------------------------------------------------------------
    */

    public function __construct(SellerService $sellerService)
    {
        $this->sellerService = $sellerService;
    }


    /*
    |--------------------------------------------------------------------------
    | Dashboard do vendedor
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $seller = $this->sellerService
            ->getAuthenticatedSeller();

        $myProducts = $this->sellerService
            ->getProducts($seller);

        $myServices = $this->sellerService
            ->getServices($seller);

        return view(
            'seller.index',
            compact(
                'myProducts',
                'myServices'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Formulário de criação
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        return view('seller.create', [
            'categories' => Category::orderBy('nome')->get(),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Salvar Produto ou Serviço
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',

            'type' => 'required|in:product,service',

            'price' => 'required|numeric|min:0',

            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],

            'stock' => [
                Rule::requiredIf($request->input('type') === 'product'),
                'nullable',
                'integer',
                'min:0',
            ],

            'image' =>
            'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',

            'description' => 'required|string',

            'peso' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',

            'duration' => [
                Rule::requiredIf($request->input('type') === 'service'),
                'nullable',
                'integer',
                'min:1',
            ],

            'localAtendimento' => [
                Rule::requiredIf($request->input('type') === 'service'),
                'nullable',
                'in:presencial,online,ambos',
            ],

            'cupom_description' =>
            'nullable|string|max:50',

            'value_discount' =>
            'nullable|numeric|min:0',
        ]);

        $seller = $this->sellerService
            ->getAuthenticatedSeller();

        $this->sellerService->createAnnouncement(
            $validated,
            $request,
            $seller
        );

        return redirect()
            ->route('seller.index')
            ->with(
                'success',
                'Anúncio cadastrado com sucesso!'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Editar Produto
    |--------------------------------------------------------------------------
    */

    public function editProduct(Product $product)
    {
        $seller = $this->sellerService
            ->getAuthenticatedSeller();

        $this->sellerService
            ->authorizeProduct($product, $seller);

        return view(
            'seller.edit',
            [
                'product' => $product,
                'categories' => Category::orderBy('nome')->get(),
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Atualizar Produto
    |--------------------------------------------------------------------------
    */

    public function updateProduct(
        Request $request,
        Product $product
    ) {

        $seller = $this->sellerService
            ->getAuthenticatedSeller();

        $this->sellerService
            ->authorizeProduct($product, $seller);

        $validated = $request->validate([
            'name' => 'required|string|max:255',

            'description' => 'required|string',

            'price' => 'required|numeric|min:0',

            'category_id' => 'required|integer|exists:categories,id',
            'stock' => 'required|integer|min:0',
            'peso' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',

            'image' =>
            'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',

            'is_featured' =>
            'nullable|boolean',

            'cupom_description' =>
            'nullable|string|max:50',

            'value_discount' =>
            'nullable|numeric|min:0',
        ]);

        $this->sellerService->updateProduct(
            $product,
            $validated,
            $request
        );

        return redirect()
            ->route('seller.index')
            ->with(
                'success',
                'Produto atualizado com sucesso!'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Excluir Produto
    |--------------------------------------------------------------------------
    */

    public function destroyProduct(Product $product)
    {
        $seller = $this->sellerService
            ->getAuthenticatedSeller();

        $this->sellerService
            ->authorizeProduct($product, $seller);

        $this->sellerService
            ->deleteProduct($product);

        return redirect()
            ->route('seller.index')
            ->with(
                'success',
                'Produto excluído com sucesso!'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Editar Serviço
    |--------------------------------------------------------------------------
    */

    public function editService(Service $service)
    {
        $seller = $this->sellerService
            ->getAuthenticatedSeller();

        $this->sellerService
            ->authorizeService($service, $seller);

        return view(
            'seller.edit',
            [
                'product' => $service,
                'categories' => Category::orderBy('nome')->get(),
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Atualizar Serviço
    |--------------------------------------------------------------------------
    */

    public function updateService(
        Request $request,
        Service $service
    ) {

        $seller = $this->sellerService
            ->getAuthenticatedSeller();

        $this->sellerService
            ->authorizeService($service, $seller);

        $validated = $request->validate([
            'name' => 'required|string|max:255',

            'description' => 'required|string',

            'price' => 'required|numeric|min:0',

            'category_id' => 'required|integer|exists:categories,id',
            'duration' => 'nullable|integer|min:1',
            'localAtendimento' => 'required|in:presencial,online,ambos',

            'image' =>
            'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',

            'is_featured' =>
            'nullable|boolean',

            'cupom_description' =>
            'nullable|string|max:50',

            'value_discount' =>
            'nullable|numeric|min:0',
        ]);

        $this->sellerService->updateService(
            $service,
            $validated,
            $request
        );

        return redirect()
            ->route('seller.index')
            ->with(
                'success',
                'Serviço atualizado com sucesso!'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Excluir Serviço
    |--------------------------------------------------------------------------
    */

    public function destroyService(Service $service)
    {
        $seller = $this->sellerService
            ->getAuthenticatedSeller();

        $this->sellerService
            ->authorizeService($service, $seller);

        $this->sellerService
            ->deleteService($service);

        return redirect()
            ->route('seller.index')
            ->with(
                'success',
                'Serviço excluído com sucesso!'
            );
    }
}
