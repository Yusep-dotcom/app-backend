import { useEffect, useState } from "react";
import { Head, Link, useForm } from "@inertiajs/react";
import { ArrowLeft, ImagePlus, Package2, Plus, Trash2, X } from "lucide-react";
import {
    index as productsIndex,
    store,
    update,
} from "@/actions/App/Http/Controllers/ProductController";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { localizeProductCategory } from "@/lib/product-categories";

type ProductOption = {
    id: number;
    name: string;
};

type ProductAttribute = {
    id: number;
    name: string;
    values: string[];
    use_for_variations: boolean;
};

type ProductVariant = {
    id: number;
    sku: string | null;
    attributes: Record<string, string>;
    price: number | string;
    stock: number;
};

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
    upsells: ProductOption[];
    cross_sells: ProductOption[];
    attributes: ProductAttribute[];
    variants: ProductVariant[];
};

type AttributeInput = {
    name: string;
    values: string;
    use_for_variations: boolean;
};

type VariantInput = {
    sku: string;
    attributes: Record<string, string>;
    price: string;
    stock: string;
};

type ProductFormData = {
    _method: "post" | "put";
    name: string;
    category: string;
    sku: string;
    description: string;
    image: File | null;
    weight: string;
    height: string;
    width: string;
    length: string;
    tax_status: string;
    tax_class: string;
    upsells: string[];
    cross_sells: string[];
    attributes: AttributeInput[];
    variants: VariantInput[];
};

type Props = {
    allProducts: ProductOption[];
    categories: string[];
    product?: Product;
};

const fieldClassName =
    "w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none transition focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50";

function getInitialData(product?: Product): ProductFormData {
    return {
        _method: product ? "put" : "post",
        name: product?.name ?? "",
        category: product?.category ?? "",
        sku: product?.sku ?? "",
        description: product?.description ?? "",
        image: null,
        weight: String(product?.weight ?? 0),
        height: String(product?.height ?? 0),
        width: String(product?.width ?? 0),
        length: String(product?.length ?? 0),
        tax_status: product?.tax_status ?? "Taxable",
        tax_class: product?.tax_class ?? "Standard",
        upsells: product?.upsells?.map(({ id }) => String(id)) ?? [],
        cross_sells: product?.cross_sells?.map(({ id }) => String(id)) ?? [],
        attributes:
            product?.attributes.map((attribute) => ({
                name: attribute.name,
                values: attribute.values.join(", "),
                use_for_variations: attribute.use_for_variations,
            })) ?? [],
        variants:
            product?.variants.map((variant) => ({
                sku: variant.sku ?? "",
                attributes: variant.attributes,
                price: String(variant.price),
                stock: String(variant.stock),
            })) ?? [],
    };
}

export default function ProductForm({
    allProducts,
    categories,
    product,
}: Props) {
    const { data, setData, post, processing, errors } =
        useForm<ProductFormData>(getInitialData(product));
    const [imagePreview, setImagePreview] = useState(
        product?.image_url ?? null,
    );
    const formErrors = errors as Record<string, string | undefined>;
    const variationAttributes = data.attributes.filter(
        (attribute) =>
            attribute.use_for_variations && attribute.name.trim() !== "",
    );

    useEffect(() => {
        if (!data.image) {
            setImagePreview(product?.image_url ?? null);

            return;
        }

        const previewUrl = URL.createObjectURL(data.image);
        setImagePreview(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [data.image, product?.image_url]);

    const errorFor = (field: string): string | undefined => formErrors[field];

    const addRelatedProduct = (
        field: "upsells" | "cross_sells",
        productId: string,
    ) => {
        if (productId === "") {
            return;
        }

        if (field === "upsells" && !data.upsells.includes(productId)) {
            setData("upsells", [...data.upsells, productId]);
        }

        if (field === "cross_sells" && !data.cross_sells.includes(productId)) {
            setData("cross_sells", [...data.cross_sells, productId]);
        }
    };

    const removeRelatedProduct = (
        field: "upsells" | "cross_sells",
        productId: string,
    ) => {
        if (field === "upsells") {
            setData(
                "upsells",
                data.upsells.filter((selectedId) => selectedId !== productId),
            );
        } else {
            setData(
                "cross_sells",
                data.cross_sells.filter(
                    (selectedId) => selectedId !== productId,
                ),
            );
        }
    };

    const addAttribute = () => {
        setData("attributes", [
            ...data.attributes,
            { name: "", values: "", use_for_variations: false },
        ]);
    };

    const updateAttribute = (
        index: number,
        field: keyof AttributeInput,
        value: string | boolean,
    ) => {
        setData(
            "attributes",
            data.attributes.map((attribute, attributeIndex) =>
                attributeIndex === index
                    ? { ...attribute, [field]: value }
                    : attribute,
            ),
        );
    };

    const removeAttribute = (index: number) => {
        setData(
            "attributes",
            data.attributes.filter(
                (_, attributeIndex) => attributeIndex !== index,
            ),
        );
    };

    const addVariant = () => {
        const attributes = Object.fromEntries(
            variationAttributes.map((attribute) => [attribute.name, ""]),
        );

        setData("variants", [
            ...data.variants,
            { sku: "", attributes, price: "0", stock: "0" },
        ]);
    };

    const updateVariant = (
        index: number,
        field: "sku" | "price" | "stock",
        value: string,
    ) => {
        setData(
            "variants",
            data.variants.map((variant, variantIndex) =>
                variantIndex === index
                    ? { ...variant, [field]: value }
                    : variant,
            ),
        );
    };

    const updateVariantAttribute = (
        index: number,
        name: string,
        value: string,
    ) => {
        setData(
            "variants",
            data.variants.map((variant, variantIndex) =>
                variantIndex === index
                    ? {
                          ...variant,
                          attributes: { ...variant.attributes, [name]: value },
                      }
                    : variant,
            ),
        );
    };

    const removeVariant = (index: number) => {
        setData(
            "variants",
            data.variants.filter((_, variantIndex) => variantIndex !== index),
        );
    };

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post(product ? update.url(product.id) : store.url(), {
            forceFormData: true,
        });
    };

    return (
        <>
            <Head title={product ? `Edit ${product.name}` : "Tambah Produk"} />
            <main className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 md:p-8">
                <form
                    onSubmit={handleSubmit}
                    className="overflow-hidden rounded-2xl border bg-card shadow-sm"
                >
                    <div className="space-y-8 p-5 md:p-8">
                        <section className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                            <div className="rounded-xl border bg-muted/10 p-5">
                                <div className="mb-5 flex items-center gap-3">
                                    <span className="flex size-7 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground">
                                        1
                                    </span>
                                    <div>
                                        <h2 className="font-semibold">
                                            Informasi utama
                                        </h2>
                                        <p className="text-xs text-muted-foreground">
                                            Identitas dan deskripsi katalog
                                        </p>
                                    </div>
                                </div>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="space-y-2 sm:col-span-2">
                                        <Label htmlFor="name">
                                            Nama produk *
                                        </Label>
                                        <Input
                                            id="name"
                                            value={data.name}
                                            onChange={(event) =>
                                                setData(
                                                    "name",
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Contoh: Sepatu Heels Aurora"
                                            aria-invalid={Boolean(
                                                errorFor("name"),
                                            )}
                                            required
                                        />
                                        {errorFor("name") && (
                                            <p className="text-sm text-destructive">
                                                {errorFor("name")}
                                            </p>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="category">
                                            Kategori *
                                        </Label>
                                        <select
                                            id="category"
                                            className={fieldClassName}
                                            value={data.category}
                                            onChange={(event) =>
                                                setData(
                                                    "category",
                                                    event.target.value,
                                                )
                                            }
                                            aria-invalid={Boolean(
                                                errorFor("category"),
                                            )}
                                            required
                                        >
                                            <option value="" disabled>
                                                Pilih kategori
                                            </option>
                                            {categories.map((category) => (
                                                <option
                                                    key={category}
                                                    value={category}
                                                >
                                                    {localizeProductCategory(
                                                        category,
                                                    )}
                                                </option>
                                            ))}
                                        </select>
                                        {errorFor("category") && (
                                            <p className="text-sm text-destructive">
                                                {errorFor("category")}
                                            </p>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="sku">Kode SKU</Label>
                                        <Input
                                            id="sku"
                                            value={data.sku}
                                            onChange={(event) =>
                                                setData(
                                                    "sku",
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="AURORA-001"
                                            aria-invalid={Boolean(
                                                errorFor("sku"),
                                            )}
                                        />
                                        {errorFor("sku") && (
                                            <p className="text-sm text-destructive">
                                                {errorFor("sku")}
                                            </p>
                                        )}
                                    </div>

                                    <div className="space-y-2 sm:col-span-2">
                                        <Label htmlFor="description">
                                            Deskripsi produk
                                        </Label>
                                        <textarea
                                            id="description"
                                            className={`${fieldClassName} min-h-32 resize-y`}
                                            value={data.description}
                                            onChange={(event) =>
                                                setData(
                                                    "description",
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Tulis keunggulan, bahan, atau cara perawatan..."
                                        />
                                        {errorFor("description") && (
                                            <p className="text-sm text-destructive">
                                                {errorFor("description")}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            </div>

                            <aside className="space-y-5">
                                <div className="space-y-2 rounded-xl border p-4">
                                    <Label htmlFor="image">Gambar sampul</Label>
                                    <label
                                        htmlFor="image"
                                        className="flex min-h-52 cursor-pointer flex-col items-center justify-center gap-3 overflow-hidden rounded-lg border border-dashed bg-muted/30 p-3 text-center text-sm text-muted-foreground transition hover:border-primary/50 hover:bg-primary/5"
                                    >
                                        {imagePreview ? (
                                            <img
                                                src={imagePreview}
                                                alt="Pratinjau gambar produk"
                                                className="h-44 w-full rounded-md object-cover"
                                            />
                                        ) : (
                                            <>
                                                <span className="flex size-12 items-center justify-center rounded-full bg-background shadow-sm">
                                                    <ImagePlus className="size-5" />
                                                </span>
                                                <span>
                                                    Unggah atau ubah gambar
                                                </span>
                                            </>
                                        )}
                                        <Input
                                            id="image"
                                            type="file"
                                            accept="image/*"
                                            className="sr-only"
                                            onChange={(event) =>
                                                setData(
                                                    "image",
                                                    event.target.files?.[0] ??
                                                        null,
                                                )
                                            }
                                        />
                                    </label>
                                    <p className="text-xs text-muted-foreground">
                                        Format umum, maksimal 2 MB.
                                    </p>
                                    {errorFor("image") && (
                                        <p className="text-sm text-destructive">
                                            {errorFor("image")}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-4 rounded-xl border p-4">
                                    <RelatedProductSelector
                                        label="Produk upsell"
                                        field="upsells"
                                        allProducts={allProducts}
                                        selectedIds={data.upsells}
                                        onAdd={addRelatedProduct}
                                        onRemove={removeRelatedProduct}
                                    />
                                    <div className="border-t" />
                                    <RelatedProductSelector
                                        label="Produk cross-sell"
                                        field="cross_sells"
                                        allProducts={allProducts}
                                        selectedIds={data.cross_sells}
                                        onAdd={addRelatedProduct}
                                        onRemove={removeRelatedProduct}
                                    />
                                    {(["upsells", "cross_sells"] as const).map(
                                        (field) =>
                                            errorFor(field) ? (
                                                <p
                                                    key={field}
                                                    className="text-sm text-destructive"
                                                >
                                                    {errorFor(field)}
                                                </p>
                                            ) : null,
                                    )}
                                </div>
                            </aside>
                        </section>

                        <section className="space-y-4 rounded-lg border bg-muted/20 p-4 md:p-5">
                            <div>
                                <h2 className="font-semibold">
                                    Dimensi dan pajak
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Masukkan ukuran produk dalam satuan yang
                                    digunakan toko.
                                </p>
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                                {(
                                    [
                                        "weight",
                                        "height",
                                        "width",
                                        "length",
                                    ] as const
                                ).map((field) => (
                                    <div key={field} className="space-y-2">
                                        <Label
                                            htmlFor={field}
                                            className="capitalize"
                                        >
                                            {field === "weight"
                                                ? "Berat"
                                                : field}
                                        </Label>
                                        <Input
                                            id={field}
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={data[field]}
                                            onChange={(event) =>
                                                setData(
                                                    field,
                                                    event.target.value,
                                                )
                                            }
                                            aria-invalid={Boolean(
                                                errorFor(field),
                                            )}
                                        />
                                        {errorFor(field) && (
                                            <p className="text-sm text-destructive">
                                                {errorFor(field)}
                                            </p>
                                        )}
                                    </div>
                                ))}
                                <div className="space-y-2">
                                    <Label htmlFor="tax_status">
                                        Status pajak
                                    </Label>
                                    <select
                                        id="tax_status"
                                        className={fieldClassName}
                                        value={data.tax_status}
                                        onChange={(event) =>
                                            setData(
                                                "tax_status",
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="Taxable">
                                            Kena pajak
                                        </option>
                                        <option value="None">
                                            Tanpa pajak
                                        </option>
                                    </select>
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="tax_class">
                                        Kelas pajak
                                    </Label>
                                    <select
                                        id="tax_class"
                                        className={fieldClassName}
                                        value={data.tax_class}
                                        onChange={(event) =>
                                            setData(
                                                "tax_class",
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="Standard">
                                            Standar
                                        </option>
                                        <option value="Reduced">
                                            Dikurangi
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section className="space-y-4">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">
                                        Atribut produk
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        Pisahkan pilihan atribut dengan koma.
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={addAttribute}
                                >
                                    <Plus />
                                    Tambah atribut
                                </Button>
                            </div>

                            {data.attributes.length === 0 ? (
                                <p className="rounded-lg border border-dashed p-5 text-center text-sm text-muted-foreground">
                                    Belum ada atribut produk.
                                </p>
                            ) : (
                                <div className="space-y-3">
                                    {data.attributes.map((attribute, index) => (
                                        <div
                                            key={index}
                                            className="grid gap-3 rounded-lg border p-4 md:grid-cols-[1fr_1.5fr_auto_auto]"
                                        >
                                            <div className="space-y-2">
                                                <Label
                                                    htmlFor={`attribute-name-${index}`}
                                                >
                                                    Nama atribut
                                                </Label>
                                                <Input
                                                    id={`attribute-name-${index}`}
                                                    value={attribute.name}
                                                    onChange={(event) =>
                                                        updateAttribute(
                                                            index,
                                                            "name",
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="Contoh: Warna"
                                                    aria-invalid={Boolean(
                                                        errorFor(
                                                            `attributes.${index}.name`,
                                                        ),
                                                    )}
                                                />
                                                {errorFor(
                                                    `attributes.${index}.name`,
                                                ) && (
                                                    <p className="text-sm text-destructive">
                                                        {errorFor(
                                                            `attributes.${index}.name`,
                                                        )}
                                                    </p>
                                                )}
                                            </div>
                                            <div className="space-y-2">
                                                <Label
                                                    htmlFor={`attribute-values-${index}`}
                                                >
                                                    Nilai
                                                </Label>
                                                <Input
                                                    id={`attribute-values-${index}`}
                                                    value={attribute.values}
                                                    onChange={(event) =>
                                                        updateAttribute(
                                                            index,
                                                            "values",
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="Hitam, Merah, Putih"
                                                    aria-invalid={Boolean(
                                                        errorFor(
                                                            `attributes.${index}.values`,
                                                        ),
                                                    )}
                                                />
                                                {errorFor(
                                                    `attributes.${index}.values`,
                                                ) && (
                                                    <p className="text-sm text-destructive">
                                                        {errorFor(
                                                            `attributes.${index}.values`,
                                                        )}
                                                    </p>
                                                )}
                                            </div>
                                            <label className="flex items-center gap-2 self-end pb-2 text-sm">
                                                <input
                                                    type="checkbox"
                                                    checked={
                                                        attribute.use_for_variations
                                                    }
                                                    onChange={(event) =>
                                                        updateAttribute(
                                                            index,
                                                            "use_for_variations",
                                                            event.target
                                                                .checked,
                                                        )
                                                    }
                                                    className="size-4 accent-primary"
                                                />
                                                Untuk variasi
                                            </label>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="self-end text-destructive"
                                                aria-label={`Hapus atribut ${attribute.name || index + 1}`}
                                                onClick={() =>
                                                    removeAttribute(index)
                                                }
                                            >
                                                <Trash2 />
                                            </Button>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </section>

                        <section className="space-y-4">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">
                                        Variasi produk
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        Tambahkan kombinasi dari atribut yang
                                        dipilih untuk variasi.
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={variationAttributes.length === 0}
                                    onClick={addVariant}
                                >
                                    <Plus />
                                    Tambah variasi
                                </Button>
                            </div>

                            {variationAttributes.length === 0 && (
                                <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                                    Tandai minimal satu atribut sebagai atribut
                                    variasi.
                                </p>
                            )}

                            {data.variants.map((variant, index) => (
                                <div
                                    key={index}
                                    className="grid gap-3 rounded-lg border p-4 md:grid-cols-2 xl:grid-cols-[1fr_1.5fr_1fr_1fr_auto]"
                                >
                                    <div className="space-y-2">
                                        <Label htmlFor={`variant-sku-${index}`}>
                                            SKU variasi
                                        </Label>
                                        <Input
                                            id={`variant-sku-${index}`}
                                            value={variant.sku}
                                            onChange={(event) =>
                                                updateVariant(
                                                    index,
                                                    "sku",
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Opsional"
                                            aria-invalid={Boolean(
                                                errorFor(
                                                    `variants.${index}.sku`,
                                                ),
                                            )}
                                        />
                                        {errorFor(`variants.${index}.sku`) && (
                                            <p className="text-sm text-destructive">
                                                {errorFor(
                                                    `variants.${index}.sku`,
                                                )}
                                            </p>
                                        )}
                                    </div>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        {variationAttributes.map(
                                            (attribute) => (
                                                <div
                                                    key={attribute.name}
                                                    className="space-y-2"
                                                >
                                                    <Label
                                                        htmlFor={`variant-${index}-${attribute.name}`}
                                                    >
                                                        {attribute.name}
                                                    </Label>
                                                    <Input
                                                        id={`variant-${index}-${attribute.name}`}
                                                        value={
                                                            variant.attributes[
                                                                attribute.name
                                                            ] ?? ""
                                                        }
                                                        onChange={(event) =>
                                                            updateVariantAttribute(
                                                                index,
                                                                attribute.name,
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        placeholder={attribute.values
                                                            .split(",")[0]
                                                            ?.trim()}
                                                    />
                                                </div>
                                            ),
                                        )}
                                    </div>
                                    <div className="space-y-2">
                                        <Label
                                            htmlFor={`variant-price-${index}`}
                                        >
                                            Harga
                                        </Label>
                                        <Input
                                            id={`variant-price-${index}`}
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={variant.price}
                                            onChange={(event) =>
                                                updateVariant(
                                                    index,
                                                    "price",
                                                    event.target.value,
                                                )
                                            }
                                            aria-invalid={Boolean(
                                                errorFor(
                                                    `variants.${index}.price`,
                                                ),
                                            )}
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label
                                            htmlFor={`variant-stock-${index}`}
                                        >
                                            Stok
                                        </Label>
                                        <Input
                                            id={`variant-stock-${index}`}
                                            type="number"
                                            min="0"
                                            step="1"
                                            value={variant.stock}
                                            onChange={(event) =>
                                                updateVariant(
                                                    index,
                                                    "stock",
                                                    event.target.value,
                                                )
                                            }
                                            aria-invalid={Boolean(
                                                errorFor(
                                                    `variants.${index}.stock`,
                                                ),
                                            )}
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="self-end text-destructive"
                                        aria-label={`Hapus variasi ${index + 1}`}
                                        onClick={() => removeVariant(index)}
                                    >
                                        <X />
                                    </Button>
                                </div>
                            ))}
                        </section>
                    </div>

                    <footer className="flex flex-col-reverse gap-3 border-t bg-muted/20 px-5 py-4 sm:flex-row sm:justify-end md:px-8">
                        <Button asChild type="button" variant="outline">
                            <Link href={productsIndex()}>Batal</Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing
                                ? "Menyimpan..."
                                : product
                                  ? "Simpan perubahan"
                                  : "Simpan produk"}
                        </Button>
                    </footer>
                </form>
            </main>
        </>
    );
}

type RelatedProductSelectorProps = {
    label: string;
    field: "upsells" | "cross_sells";
    allProducts: ProductOption[];
    selectedIds: string[];
    onAdd: (field: "upsells" | "cross_sells", productId: string) => void;
    onRemove: (field: "upsells" | "cross_sells", productId: string) => void;
};

function RelatedProductSelector({
    label,
    field,
    allProducts,
    selectedIds,
    onAdd,
    onRemove,
}: RelatedProductSelectorProps) {
    const availableProducts = allProducts.filter(
        (product) => !selectedIds.includes(String(product.id)),
    );

    return (
        <div className="space-y-2">
            <Label htmlFor={field}>{label}</Label>
            <select
                id={field}
                className={fieldClassName}
                value=""
                onChange={(event) => onAdd(field, event.target.value)}
            >
                <option value="">Pilih produk</option>
                {availableProducts.map((product) => (
                    <option key={product.id} value={product.id}>
                        {product.name}
                    </option>
                ))}
            </select>
            {selectedIds.length > 0 && (
                <div className="flex flex-wrap gap-2">
                    {selectedIds.map((id) => {
                        const selectedProduct = allProducts.find(
                            (product) => String(product.id) === id,
                        );

                        return (
                            <span
                                key={id}
                                className="inline-flex items-center gap-1 rounded-full bg-primary/10 px-3 py-1 text-xs font-medium text-primary"
                            >
                                {selectedProduct?.name ?? `Produk #${id}`}
                                <button
                                    type="button"
                                    className="rounded-full p-0.5 hover:bg-primary/15"
                                    aria-label={`Hapus ${selectedProduct?.name ?? "produk"} dari ${label}`}
                                    onClick={() => onRemove(field, id)}
                                >
                                    <X className="size-3" />
                                </button>
                            </span>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
