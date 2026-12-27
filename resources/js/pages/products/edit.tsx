import ProductForm from '@/components/products/product-form';
import { index as productsIndex } from '@/actions/App/Http/Controllers/ProductController';

type Product = {
    id: number;
    name: string;
    category: string;
    sku: string | null;
    description: string | null;
    image_url: string | null;
    weight: number | string;
    height: number | string;
    width: number | string;
    length: number | string;
    tax_status: string;
    tax_class: string;
    upsells: { id: number; name: string }[];
    cross_sells: { id: number; name: string }[];
    attributes: {
        id: number;
        name: string;
        values: string[];
        use_for_variations: boolean;
    }[];
    variants: {
        id: number;
        sku: string | null;
        attributes: Record<string, string>;
        price: number | string;
        stock: number;
    }[];
};

type Props = {
    allProducts: { id: number; name: string }[];
    categories: string[];
    product: Product;
};

export default function EditProduct(props: Props) {
    return <ProductForm {...props} />;
}

EditProduct.layout = {
    breadcrumbs: [
        { title: 'Produk', href: productsIndex() },
        { title: 'Edit Produk', href: productsIndex() },
    ],
};
