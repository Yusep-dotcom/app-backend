import { Head, Link, usePage } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

interface Props {
    wilayah_desa: {
        id: number;
        kode_desa: string;
        nama_desa: string;
        kecamatan: string;
        created_at: string | null;
        updated_at: string | null;
    };
}

interface PageProps {
    auth?: {
        user?: {
            role?: string;
        };
    };
    [key: string]: unknown;
}

export default function WilayahDesaShow({ wilayah_desa }: Props) {
    const { auth } = usePage<PageProps>().props;
    const isAdmin = auth?.user?.role === "administrator";

    return (
        <>
            <Head title="Detail Wilayah Desa" />
            <div className="p-4">
                <Card className="max-w-lg">
                    <CardHeader>
                        <CardTitle>Detail Wilayah Desa</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="grid grid-cols-3 gap-2 text-sm">
                            <span className="font-medium text-muted-foreground">
                                Kode Desa
                            </span>
                            <span className="col-span-2 font-mono">
                                {wilayah_desa.kode_desa}
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Nama Desa
                            </span>
                            <span className="col-span-2">
                                {wilayah_desa.nama_desa}
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Kecamatan
                            </span>
                            <span className="col-span-2">
                                {wilayah_desa.kecamatan}
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Dibuat
                            </span>
                            <span className="col-span-2">
                                {wilayah_desa.created_at ?? "-"}
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Diperbarui
                            </span>
                            <span className="col-span-2">
                                {wilayah_desa.updated_at ?? "-"}
                            </span>
                        </div>

                        <div className="flex gap-2 pt-2">
                            <Button asChild variant="outline">
                                <Link href="/wilayah-desas">Kembali</Link>
                            </Button>
                            {isAdmin && (
                                <Button asChild>
                                    <Link
                                        href={`/wilayah-desas/${wilayah_desa.id}/edit`}
                                    >
                                        Edit
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

WilayahDesaShow.layout = {
    breadcrumbs: [
        { title: "Data Wilayah Desa", href: "/wilayah-desas" },
        { title: "Detail Wilayah Desa", href: "/wilayah-desas" },
    ],
};
