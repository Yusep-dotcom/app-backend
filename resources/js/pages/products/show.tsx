import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Pencil } from 'lucide-react';
import {
    edit as editProduct,
    index as productsIndex,
    show as showProduct,
} from '@/actions/App/Http/Controllers/ProductController';
import { Button } from '@/components/ui/button';
import { localizeProductCategory } from '@/lib/product-categories';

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
    product: Product;
};

export default function ShowProduct({ product }: Props) {
    return (
        <>
            <Head title={product.name} />
            <main className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-8">
                <header className="flex flex-wrap items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Button asChild size="icon" variant="outline">
                            <Link
                                href={productsIndex()}
                                aria-label="Kembali ke daftar produk"
                            >
                                <ArrowLeft />
                            </Link>
                        </Button>
                        <div>
                            <p className="text-sm text-muted-foreground">
                                Detail produk
                            </p>
                            <h1 className="text-2xl font-semibold">
                                {product.name}
                            </h1>
                        </div>
                    </div>
                    <Button asChild>
                        <Link href={editProduct(product.id)}>
                            <Pencil />
                            Edit produk
                        </Link>
                    </Button>
                </header>

                <section className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_1.5fr]">
                    <div className="overflow-hidden rounded-xl border bg-card">
                        {product.image_url ? (
                            <img
                                src={product.image_url}
                                alt={product.name}
                                className="aspect-square w-full object-cover"
                            />
                        ) : (
                            <div className="flex aspect-square items-center justify-center bg-muted text-muted-foreground">
                                Tidak ada gambar
                            </div>
                        )}
                    </div>

                    <div className="space-y-6 rounded-xl border bg-card p-5 md:p-7">
                        <div className="space-y-2">
                            <span className="rounded-full bg-primary/10 px-3 py-1 text-xs font-medium text-primary">
                                {localizeProductCategory(product.category)}
                            </span>
                            <h2 className="pt-2 text-2xl font-semibold">
                                {product.name}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                SKU: {product.sku || '—'}
                            </p>
                            {product.description && (
                                <p className="pt-2 text-sm leading-6 whitespace-pre-line">
                                    {product.description}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-3 border-y py-5 sm:grid-cols-2">
                            {[
                                ['Berat', product.weight],
                                ['Tinggi', product.height],
                                ['Lebar', product.width],
                                ['Panjang', product.length],
                                ['Status pajak', product.tax_status],
                                ['Kelas pajak', product.tax_class],
                            ].map(([label, value]) => (
                                <div
                                    key={label}
                                    className="rounded-lg bg-muted/40 p-3"
                                >
                                    <p className="text-xs text-muted-foreground">
                                        {label}
                                    </p>
                                    <p className="font-medium">{value}</p>
                                </div>
                            ))}
                        </div>

                        <div className="space-y-3">
                            <h3 className="font-semibold">Atribut</h3>
                            {product.attributes.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Tidak ada atribut.
                                </p>
                            ) : (
                                product.attributes.map((attribute) => (
                                    <div
                                        key={attribute.id}
                                        className="flex flex-wrap justify-between gap-2 rounded-lg border px-3 py-2 text-sm"
                                    >
                                        <span className="font-medium">
                                            {attribute.name}
                                            {attribute.use_for_variations && (
                                                <span className="ml-2 text-xs text-primary">
                                                    variasi
                                                </span>
                                            )}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {attribute.values.join(', ')}
                                        </span>
                                    </div>
                                ))
                            )}
                        </div>

                        <div className="space-y-3">
                            <h3 className="font-semibold">Variasi produk</h3>
                            {product.variants.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Tidak ada variasi.
                                </p>
                            ) : (
                                product.variants.map((variant) => (
                                    <div
                                        key={variant.id}
                                        className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3 text-sm"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {Object.entries(
                                                    variant.attributes,
                                                )
                                                    .map(
                                                        ([name, value]) =>
                                                            `${name}: ${value}`,
                                                    )
                                                    .join(' · ') || 'Variasi'}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                SKU: {variant.sku || '—'}
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <p>Harga: {variant.price}</p>
                                            <p className="text-xs text-muted-foreground">
                                                Stok: {variant.stock}
                                            </p>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>

                        {(product.upsells.length > 0 ||
                            product.cross_sells.length > 0) && (
                            <div className="grid gap-4 border-t pt-5 sm:grid-cols-2">
                                <RelatedList
                                    title="Upsell"
                                    products={product.upsells}
                                />
                                <RelatedList
                                    title="Cross-sell"
                                    products={product.cross_sells}
                                />
                            </div>
                        )}
                    </div>
                </section>
            </main>
        </>
    );
}

function RelatedList({
    title,
    products,
}: {
    title: string;
    products: { id: number; name: string }[];
}) {
    return (
        <div className="space-y-2">
            <h3 className="text-sm font-semibold">{title}</h3>
            {products.map((product) => (
                <Link
                    key={product.id}
                    href={showProduct(product.id)}
                    className="block text-sm text-primary hover:underline"
                >
                    {product.name}
                </Link>
            ))}
        </div>
    );
}

ShowProduct.layout = {
    breadcrumbs: [
        { title: 'Produk', href: productsIndex() },
        { title: 'Detail produk', href: productsIndex() },
    ],
};
