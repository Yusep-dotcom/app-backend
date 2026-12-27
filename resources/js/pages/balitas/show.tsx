import { Head, Link, usePage } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

interface Props {
    balita: {
        id: number;
        wilayah_desa_id: number;
        nama_desa: string;
        kecamatan: string;
        nik_balita: string;
        nama_balita: string;
        nama_orang_tua: string;
        jenis_kelamin: string;
        tanggal_lahir: string;
        berat_lahir_kg: number;
        asi_eksklusif: boolean;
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

export default function BalitaShow({ balita }: Props) {
    const { auth } = usePage<PageProps>().props;
    const role = auth?.user?.role;
    const canEdit =
        role === "administrator" ||
        role === "petugas_gizi" ||
        role === "kader_posyandu";

    return (
        <>
            <Head title="Detail Balita" />
            <div className="p-4">
                <Card className="max-w-lg">
                    <CardHeader>
                        <CardTitle>Detail Data Balita</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="grid grid-cols-3 gap-2 text-sm">
                            <span className="font-medium text-muted-foreground">
                                NIK Balita
                            </span>
                            <span className="col-span-2 font-mono">
                                {balita.nik_balita}
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Nama Balita
                            </span>
                            <span className="col-span-2 font-medium">
                                {balita.nama_balita}
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Nama Orang Tua
                            </span>
                            <span className="col-span-2">
                                {balita.nama_orang_tua}
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Wilayah Desa
                            </span>
                            <span className="col-span-2">
                                {balita.nama_desa} ({balita.kecamatan})
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Jenis Kelamin
                            </span>
                            <span className="col-span-2">
                                {balita.jenis_kelamin}
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Tanggal Lahir
                            </span>
                            <span className="col-span-2">
                                {balita.tanggal_lahir}
                            </span>

                            <span className="font-medium text-muted-foreground">
                                Berat Lahir
                            </span>
                            <span className="col-span-2">
                                {balita.berat_lahir_kg} kg
                            </span>

                            <span className="font-medium text-muted-foreground">
                                ASI Eksklusif
                            </span>
                            <span className="col-span-2">
                                <Badge
                                    variant={
                                        balita.asi_eksklusif
                                            ? "default"
                                            : "secondary"
                                    }
                                >
                                    {balita.asi_eksklusif ? "Ya" : "Tidak"}
                                </Badge>
                            </span>
                        </div>

                        <div className="flex gap-2 pt-2">
                            <Button asChild variant="outline">
                                <Link href="/balitas">Kembali</Link>
                            </Button>
                            {canEdit && (
                                <Button asChild>
                                    <Link href={`/balitas/${balita.id}/edit`}>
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

BalitaShow.layout = {
    breadcrumbs: [
        { title: "Data Balita", href: "/balitas" },
        { title: "Detail Balita", href: "/balitas" },
    ],
};
