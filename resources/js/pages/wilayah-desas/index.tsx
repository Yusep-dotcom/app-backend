import { Head, Link, router, usePage } from "@inertiajs/react";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { useState } from "react";
import DeleteWilayahDesaButton from "@/components/delete-wilayah-desa-button";

type WilayahDesa = {
    id: number;
    kode_desa: string;
    nama_desa: string;
    kecamatan: string;
    s_url: string;
    e_url: string;
    d_url: string;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

interface Props {
    wilayah_desas: {
        data: WilayahDesa[];
        links?: PaginationLink[];
    };
    filters: {
        search: string | null;
    };
    c_url: string;
}

interface PageProps {
    flash?: {
        success?: string;
        error?: string;
    };
    auth?: {
        user?: {
            role?: string;
        };
    };
    [key: string]: unknown;
}

export default function WilayahDesaIndex({
    wilayah_desas,
    filters,
    c_url,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? "");
    const { flash, auth } = usePage<PageProps>().props;
    const currentUserRole = auth?.user?.role;

    const isAdmin = currentUserRole === "administrator";

    return (
        <>
            <Head title="Data Wilayah Desa" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="relative min-h-screen flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                    {/* Pesan sukses */}
                    {flash?.success && (
                        <div className="m-4 rounded border border-green-300 bg-green-50 p-3 text-green-800">
                            {flash.success}
                        </div>
                    )}

                    {/* Pesan error */}
                    {flash?.error && (
                        <div className="m-4 rounded border border-red-300 bg-red-50 p-3 text-red-800">
                            {flash.error}
                        </div>
                    )}

                    {/* Toolbar: search di kiri, tombol di kanan */}
                    <div className="flex items-center justify-between gap-2 p-4">
                        <Input
                            className="max-w-sm"
                            placeholder="Cari Kode Desa, Nama Desa, atau Kecamatan"
                            value={search}
                            onChange={(e) => {
                                const value = e.target.value;
                                setSearch(value);
                                router.get(
                                    "/wilayah-desas",
                                    { search: value },
                                    { preserveState: true, replace: true },
                                );
                            }}
                        />

                        {isAdmin && (
                            <Button asChild>
                                <Link href={c_url || "/wilayah-desas/create"}>
                                    Tambah Wilayah Desa
                                </Link>
                            </Button>
                        )}
                    </div>

                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Kode Desa</TableHead>
                                <TableHead>Nama Desa</TableHead>
                                <TableHead>Kecamatan</TableHead>
                                <TableHead>Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {wilayah_desas.data.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={4}
                                        className="py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada data wilayah desa.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                wilayah_desas.data.map((wilayah) => (
                                    <TableRow key={wilayah.id}>
                                        <TableCell className="font-mono">
                                            {wilayah.kode_desa}
                                        </TableCell>
                                        <TableCell className="font-medium">
                                            {wilayah.nama_desa}
                                        </TableCell>
                                        <TableCell>
                                            {wilayah.kecamatan}
                                        </TableCell>
                                        <TableCell className="flex gap-2">
                                            <Button
                                                asChild
                                                variant="secondary"
                                                size="sm"
                                            >
                                                <Link
                                                    href={`/wilayah-desas/${wilayah.id}`}
                                                >
                                                    Detail
                                                </Link>
                                            </Button>

                                            {isAdmin && (
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                    size="sm"
                                                >
                                                    <Link
                                                        href={`/wilayah-desas/${wilayah.id}/edit`}
                                                    >
                                                        Edit
                                                    </Link>
                                                </Button>
                                            )}

                                            {isAdmin && (
                                                <DeleteWilayahDesaButton
                                                    wilayahDesaId={wilayah.id}
                                                />
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>

                    {/* Pagination */}
                    {wilayah_desas.links && wilayah_desas.links.length > 3 && (
                        <div className="flex flex-wrap items-center justify-end gap-1 p-4">
                            {wilayah_desas.links.map((link, index) => (
                                <Button
                                    key={index}
                                    variant={
                                        link.active ? "default" : "outline"
                                    }
                                    size="sm"
                                    disabled={!link.url}
                                    onClick={() => {
                                        if (link.url) {
                                            router.visit(link.url, {
                                                preserveState: true,
                                            });
                                        }
                                    }}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

WilayahDesaIndex.layout = {
    breadcrumbs: [
        {
            title: "Data Wilayah Desa",
            href: "/wilayah-desas",
        },
    ],
};
