import ProductForm from "@/components/products/product-form";
import {
    create as createProduct,
    index as productsIndex,
} from "@/actions/App/Http/Controllers/ProductController";

type Props = {
    allProducts: { id: number; name: string }[];
    categories: string[];
};

export default function CreateProduct(props: Props) {
    return <ProductForm {...props} />;
}

CreateProduct.layout = {
    breadcrumbs: [
        { title: "Produk", href: productsIndex() },
        { title: "Tambah Produk", href: createProduct() },
    ],
};
