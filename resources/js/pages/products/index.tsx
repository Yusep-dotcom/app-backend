import { FormEvent, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp, PackagePlus, Search } from 'lucide-react';
import {
    create as createProduct,
    destroy,
    edit as editProduct,
    index as productsIndex,
    show as showProduct,
} from '@/actions/App/Http/Controllers/ProductController';
import DeleteUserButton from '@/components/delete-user-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { localizeProductCategory } from '@/lib/product-categories';

type Product = {
    id: number;
    name: string;
    category: string;
    sku: string | null;
    image_url: string | null;
    variants_count: number;
};

type PaginationLink = {
    active: boolean;
    label: string;
    url: string | null;
};

type Props = {
    products: {
        data: Product[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: {
        search: string;
    };
};

export default function ProductIndex({ products, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const { flash } = usePage().props as {
        flash?: { success?: string; error?: string };
    };

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            productsIndex.url({
                query: search === '' ? {} : { search },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Produk" />
            <main className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 md:p-8">
                <header className="flex flex-wrap items-end justify-between gap-4"></header>

                {flash?.success && (
                    <div
                        role="status"
                        className="rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300"
                    >
                        {flash.success}
                    </div>
         
                )}
                {flash?.error && (
                    <div
                        role="alert"
                        className="rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive"
                    >
                        {flash.error}
                    </div>
                )}

                <section className="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <form
                        onSubmit={submitSearch}
                        className="flex flex-col gap-3 border-b p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        {/* Kolom Search - paling kiri */}
                        <div className="relative w-full sm:max-w-sm">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                aria-label="Cari produk"
                                className="pl-9"
                                placeholder="Cari nama atau SKU..."
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                            />
                        </div>

                        <div className="flex items-center gap-2 self-end sm:self-auto">
                            <Button type="submit" variant="outline">
                                Cari
                            </Button>
                            <Button asChild>
                                <Link href={createProduct()}>
                                    <PackagePlus />
                                    Tambah produk
                                </Link>
                            </Button>
                        </div>
                    </form>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[720px] text-sm">
                            <thead className="bg-muted/40 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Produk
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Kategori
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        SKU
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Variasi
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {products.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-14 text-center"
                                        >
                                            <div className="mx-auto flex max-w-sm flex-col items-center gap-2">
                                                <PackagePlus className="size-8 text-muted-foreground" />
                                                <p className="font-medium">
                                                    Produk belum ditemukan
                                                </p>
                                                <p className="text-muted-foreground">
                                                    Ubah kata pencarian atau
                                                    tambahkan produk baru.
                                                </p>
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    products.data.map((product) => (
                                        <tr
                                            key={product.id}
                                            className="transition-colors hover:bg-muted/30"
                                        >
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-3">
                                                    {product.image_url ? (
                                                        <img
                                                            src={
                                                                product.image_url
                                                            }
                                                            alt=""
                                                            className="size-11 rounded-md border object-cover"
                                                        />
                                                    ) : (
                                                        <div className="flex size-11 items-center justify-center rounded-md border bg-muted text-xs text-muted-foreground">
                                                            —
                                                        </div>
                                                    )}
                                                    <div className="min-w-0">
                                                        <Link
                                                            href={showProduct(
                                                                product.id,
                                                            )}
                                                            className="font-medium hover:text-primary"
                                                        >
                                                            {product.name}
                                                        </Link>
                                                        <p className="text-xs text-muted-foreground">
                                                            ID #{product.id}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <span className="rounded-full bg-muted px-2.5 py-1 text-xs font-medium">
                                                    {localizeProductCategory(
                                                        product.category,
                                                    )}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {product.sku || '—'}
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {product.variants_count}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-2">
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        <Link
                                                            href={editProduct(
                                                                product.id,
                                                            )}
                                                        >
                                                            Edit
                                                        </Link>
                                                    </Button>
                                                    <DeleteUserButton
                                                        userId={product.id}
                                                        url={destroy.url(
                                                            product.id,
                                                        )}
                                                        itemName={`produk ${product.name}`}
                                                    />
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <footer className="flex flex-col gap-3 border-t px-4 py-3 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            Menampilkan {products.from ?? 0}–{products.to ?? 0}{' '}
                            dari {products.total} produk
                        </p>
                        <nav
                            aria-label="Navigasi halaman produk"
                            className="flex flex-wrap items-center gap-1"
                        >
                            {products.links.map((link, index) => {
                                const isPrevious = index === 0;
                                const isNext =
                                    index === products.links.length - 1;
                                const label = isPrevious ? (
                                    <ArrowUp className="size-4 -rotate-90" />
                                ) : isNext ? (
                                    <ArrowDown className="size-4 -rotate-90" />
                                ) : (
                                    link.label
                                );

                                return link.url ? (
                                    <Button
                                        key={`${link.label}-${index}`}
                                        asChild
                                        size="icon"
                                        variant={
                                            link.active ? 'default' : 'outline'
                                        }
                                        className="size-8"
                                        aria-label={
                                            isPrevious
                                                ? 'Halaman sebelumnya'
                                                : isNext
                                                  ? 'Halaman berikutnya'
                                                  : `Halaman ${link.label}`
                                        }
                                    >
                                        <Link href={link.url}>{label}</Link>
                                    </Button>
                                ) : (
                                    <span
                                        key={`${link.label}-${index}`}
                                        className="flex size-8 items-center justify-center rounded-md border opacity-40"
                                        aria-hidden="true"
                                    >
                                        {label}
                                    </span>
                                );
                            })}
                        </nav>
                    </footer>
                </section>
            </main>
        </>
    );
}

ProductIndex.layout = {
    breadcrumbs: [{ title: 'Produk', href: productsIndex() }],
};
