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
    protected array $sellerConfig;


    /*
    |--------------------------------------------------------------------------
    | Construtor
    |--------------------------------------------------------------------------
    */

    public function __construct(SellerService $sellerService)
    {
        $this->sellerService = $sellerService;
        $this->sellerConfig = config('seller.validation', []);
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
                'seller',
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
            'productCategories' => Category::where('type', 'product')->orderBy('nome')->get(),
            'serviceCategories' => Category::where('type', 'service')->orderBy('nome')->get(),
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
            'name' => 'required|string|max:' . $this->sellerConfig['name_max'],

            'type' => 'required|in:product,service',

            'price' => 'required|numeric|min:0',

            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(
                    fn($query) => $query->where('type', $request->input('type'))
                ),
            ],

            'stock' => [
                Rule::requiredIf($request->input('type') === 'product'),
                'nullable',
                'integer',
                'min:0',
            ],

            'images' => 'required|array|min:1|max:' . $this->sellerConfig['images_max'],
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:' . $this->sellerConfig['image_max_kb'],

            'description' => 'required|string',

            'peso' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',

            'duration' => [
                Rule::requiredIf($request->input('type') === 'service'),
                'nullable',
                'integer',
                'min:' . $this->sellerConfig['duration_min'],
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
                'categories' => Category::where('type', 'product')->orderBy('nome')->get(),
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
            'name' => 'required|string|max:' . $this->sellerConfig['name_max'],

            'description' => 'required|string',

            'price' => 'required|numeric|min:0',

            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(
                    fn($query) => $query->where('type', 'product')
                ),
            ],
            'stock' => 'required|integer|min:0',
            'peso' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',

            'images' => 'nullable|array|max:' . $this->sellerConfig['images_max'],
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:' . $this->sellerConfig['image_max_kb'],
            'existing_images' => 'nullable|array',
            'existing_images.*' => 'string',
            'existing_images_submitted' => 'required|boolean',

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
                'categories' => Category::where('type', 'service')->orderBy('nome')->get(),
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
            'name' => 'required|string|max:' . $this->sellerConfig['name_max'],

            'description' => 'required|string',

            'price' => 'required|numeric|min:0',

            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(
                    fn($query) => $query->where('type', 'service')
                ),
            ],
            'duration' => 'nullable|integer|min:' . $this->sellerConfig['duration_min'],
            'localAtendimento' => 'required|in:presencial,online,ambos',

            'images' => 'nullable|array|max:' . $this->sellerConfig['images_max'],
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:' . $this->sellerConfig['image_max_kb'],
            'existing_images' => 'nullable|array',
            'existing_images.*' => 'string',
            'existing_images_submitted' => 'required|boolean',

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
