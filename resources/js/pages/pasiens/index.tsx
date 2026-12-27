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
import DeletePasienButton from "@/components/delete-pasien-button";

type Pasien = {
    id: number;
    user_id: number;
    name: string;
    email: string;
    nik: string;
    tanggal_lahir: string;
    jenis_kelamin: string;
    alamat: string;
    no_telepon: string;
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
    pasiens: {
        data: Pasien[];
        links?: PaginationLink[];
    };
    filters: {
        search: string;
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

export default function PasienIndex({ pasiens, filters, c_url }: Props) {
    const [search, setSearch] = useState(filters.search ?? "");
    const { flash, auth } = usePage<PageProps>().props;
    const currentUserRole = auth?.user?.role;

    const canCreateOrEdit =
        currentUserRole === "administrator" ||
        currentUserRole === "petugas_medis";
    const canDelete =
        currentUserRole === "administrator" ||
        currentUserRole === "kepala_puskesmas";

    return (
        <>
            <Head title="Data Pasien" />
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
                            placeholder="Cari NIK, Nama, atau No. Telepon"
                            value={search}
                            onChange={(e) => {
                                const value = e.target.value;
                                setSearch(value);
                                router.get(
                                    "/pasiens",
                                    { search: value },
                                    { preserveState: true, replace: true },
                                );
                            }}
                        />

                        {canCreateOrEdit && (
                            <Button asChild>
                                <Link href={c_url || "/pasiens/create"}>
                                    Tambah Pasien
                                </Link>
                            </Button>
                        )}
                    </div>

                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>NIK</TableHead>
                                <TableHead>Nama Pasien</TableHead>
                                <TableHead>Jenis Kelamin</TableHead>
                                <TableHead>Tanggal Lahir</TableHead>
                                <TableHead>No. Telepon</TableHead>
                                <TableHead>Alamat</TableHead>
                                <TableHead>Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {pasiens.data.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada data pasien.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                pasiens.data.map((pasien) => (
                                    <TableRow key={pasien.id}>
                                        <TableCell className="font-mono">
                                            {pasien.nik}
                                        </TableCell>
                                        <TableCell>
                                            <div className="font-medium">
                                                {pasien.name}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {pasien.email}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {pasien.jenis_kelamin}
                                        </TableCell>
                                        <TableCell>
                                            {pasien.tanggal_lahir}
                                        </TableCell>
                                        <TableCell>
                                            {pasien.no_telepon}
                                        </TableCell>
                                        <TableCell className="max-w-xs truncate">
                                            {pasien.alamat}
                                        </TableCell>

                                        <TableCell className="flex gap-2">
                                            <Button
                                                asChild
                                                variant="secondary"
                                                size="sm"
                                            >
                                                <Link
                                                    href={`/pasiens/${pasien.id}`}
                                                >
                                                    Detail
                                                </Link>
                                            </Button>

                                            {canCreateOrEdit && (
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                    size="sm"
                                                >
                                                    <Link
                                                        href={`/pasiens/${pasien.id}/edit`}
                                                    >
                                                        Edit
                                                    </Link>
                                                </Button>
                                            )}

                                            {canDelete && (
                                                <DeletePasienButton
                                                    pasienId={pasien.id}
                                                />
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>

                    {/* Pagination */}
                    {pasiens.links && pasiens.links.length > 3 && (
                        <div className="flex flex-wrap items-center justify-end gap-1 p-4">
                            {pasiens.links.map((link, index) => (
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

PasienIndex.layout = {
    breadcrumbs: [
        {
            title: "Data Pasien",
            href: "/pasiens",
        },
    ],
};
