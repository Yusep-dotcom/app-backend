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
import { Badge } from "@/components/ui/badge";
import { useState } from "react";
import DeleteBalitaButton from "@/components/delete-balita-button";

type Balita = {
    id: number;
    wilayah_desa_id: number;
    nama_desa: string;
    nik_balita: string;
    nama_balita: string;
    nama_orang_tua: string;
    jenis_kelamin: string;
    tanggal_lahir: string;
    berat_lahir_kg: number;
    asi_eksklusif: boolean;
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
    balitas: {
        data: Balita[];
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

export default function BalitaIndex({ balitas, filters, c_url }: Props) {
    const [search, setSearch] = useState(filters.search ?? "");
    const { flash, auth } = usePage<PageProps>().props;
    const currentUserRole = auth?.user?.role;

    const canCreateOrEdit =
        currentUserRole === "administrator" ||
        currentUserRole === "petugas_gizi" ||
        currentUserRole === "kader_posyandu";
    const canDelete =
        currentUserRole === "administrator" ||
        currentUserRole === "kepala_puskesmas";

    return (
        <>
            <Head title="Data Balita" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="relative min-h-screen flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                    {flash?.success && (
                        <div className="m-4 rounded border border-green-300 bg-green-50 p-3 text-green-800">
                            {flash.success}
                        </div>
                    )}

                    {flash?.error && (
                        <div className="m-4 rounded border border-red-300 bg-red-50 p-3 text-red-800">
                            {flash.error}
                        </div>
                    )}

                    <div className="flex items-center justify-between gap-2 p-4">
                        <Input
                            className="max-w-sm"
                            placeholder="Cari NIK, Nama Balita, Orang Tua, atau Desa"
                            value={search}
                            onChange={(e) => {
                                const value = e.target.value;
                                setSearch(value);
                                router.get(
                                    "/balitas",
                                    { search: value },
                                    { preserveState: true, replace: true },
                                );
                            }}
                        />

                        {canCreateOrEdit && (
                            <Button asChild>
                                <Link href={c_url || "/balitas/create"}>
                                    Tambah Balita
                                </Link>
                            </Button>
                        )}
                    </div>

                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>NIK Balita</TableHead>
                                <TableHead>Nama Balita</TableHead>
                                <TableHead>Orang Tua</TableHead>
                                <TableHead>Desa</TableHead>
                                <TableHead>L/P</TableHead>
                                <TableHead>Tgl Lahir</TableHead>
                                <TableHead>BB Lahir</TableHead>
                                <TableHead>ASI Eksklusif</TableHead>
                                <TableHead>Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {balitas.data.length === 0 ? (
                                <TableRow>
                                    <TableCell
                                        colSpan={9}
                                        className="py-6 text-center text-muted-foreground"
                                    >
                                        Belum ada data balita.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                balitas.data.map((balita) => (
                                    <TableRow key={balita.id}>
                                        <TableCell className="font-mono">
                                            {balita.nik_balita}
                                        </TableCell>
                                        <TableCell className="font-medium">
                                            {balita.nama_balita}
                                        </TableCell>
                                        <TableCell>
                                            {balita.nama_orang_tua}
                                        </TableCell>
                                        <TableCell>
                                            {balita.nama_desa}
                                        </TableCell>
                                        <TableCell>
                                            {balita.jenis_kelamin}
                                        </TableCell>
                                        <TableCell>
                                            {balita.tanggal_lahir}
                                        </TableCell>
                                        <TableCell>
                                            {balita.berat_lahir_kg} kg
                                        </TableCell>
                                        <TableCell>
                                            <Badge
                                                variant={
                                                    balita.asi_eksklusif
                                                        ? "default"
                                                        : "secondary"
                                                }
                                            >
                                                {balita.asi_eksklusif
                                                    ? "Ya"
                                                    : "Tidak"}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="flex gap-2">
                                            <Button
                                                asChild
                                                variant="secondary"
                                                size="sm"
                                            >
                                                <Link
                                                    href={`/balitas/${balita.id}`}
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
                                                        href={`/balitas/${balita.id}/edit`}
                                                    >
                                                        Edit
                                                    </Link>
                                                </Button>
                                            )}

                                            {canDelete && (
                                                <DeleteBalitaButton
                                                    balitaId={balita.id}
                                                />
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>

                    {balitas.links && balitas.links.length > 3 && (
                        <div className="flex flex-wrap items-center justify-end gap-1 p-4">
                            {balitas.links.map((link, index) => (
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

BalitaIndex.layout = {
    breadcrumbs: [
        {
            title: "Data Balita",
            href: "/balitas",
        },
    ],
};
