<?php

declare(strict_types=1);

/**
 * Status tile of the Unifi Network instances (HTML-SDK).
 *
 * All instances share libs/tile.html. The module keeps a state in a buffer, returns it with the
 * initial tile and pushes every change to open visualizations. The state goes to the browser,
 * therefore only fields which are meant to be displayed may be added (never pass an API response
 * as it is: the WLAN details contain the passphrase).
 */
trait UnifiTile
{
    public function GetVisualizationTile(): string
    {
        // Buffers are empty after a restart of Symcon. With long timer intervals the tile
        // would stay empty for a long time, so the data is requested once here.
        if ($this->GetBuffer('TileState') === '' && $this->GetStatus() === IS_ACTIVE) {
            $this->TileRefresh();
        }
        $state = $this->TileReadState();
        $state['kind'] = $this->TileKind();
        $state['inactive'] = $this->GetStatus() !== IS_ACTIVE;
        $json = json_encode($state, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        return str_replace('/*INITIAL_STATE*/null', (string) $json, (string) file_get_contents(__DIR__ . '/tile.html'));
    }

    /** Merges values into the state and sends the complete state to the visualization. */
    private function TileUpdate(array $values): void
    {
        $state = array_replace($this->TileReadState(), $values);
        $state['kind'] = $this->TileKind();
        $state['inactive'] = false;
        $json = (string) json_encode($state, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $this->SetBuffer('TileState', $json);
        $this->UpdateVisualizationValue($json);
    }

    /**
     * Course of logged variables for the small graph of a tile: [ key => ident ]. Only variables
     * that the user logs in the archive are used (the module never switches logging on). The
     * values of the last 6 hours are averaged into 72 equal intervals; a value stays valid until
     * the next one, because the archive only stores changes. null if nothing is logged.
     */
    private function TileHistory( array $idents ): ?array
    {
        $hours = 6;
        $points = 72;
        $archiveID = IPS_GetInstanceListByModuleID( '{43192F0B-135B-4CE7-A0A7-1475603F3060}' )[ 0 ] ?? 0;
        if ( $archiveID === 0 ) {
            return null;
        }
        $end = time();
        $start = $end - $hours * 3600;
        $step = ( $end - $start ) / $points;
        $history = [ 'hours' => $hours ];
        foreach ( $idents as $key => $ident ) {
            $variableID = @$this->GetIDForIdent( $ident );
            if ( !$variableID || !AC_GetLoggingStatus( $archiveID, $variableID ) ) {
                continue;
            }
            // Newest first; values of the day before give the level at the beginning.
            $values = array_reverse( AC_GetLoggedValues( $archiveID, $variableID, $start - 86400, $end, 0 ) );
            $series = [];
            $current = null;
            $index = 0;
            for ( $i = 0; $i < $points; $i++ ) {
                $from = $start + $i * $step;
                $to = $from + $step;
                while ( $index < count( $values ) && $values[ $index ][ 'TimeStamp' ] < $from ) {
                    $current = (float) $values[ $index++ ][ 'Value' ];
                }
                $sum = $current ?? 0.0;
                $count = $current === null ? 0 : 1;
                while ( $index < count( $values ) && $values[ $index ][ 'TimeStamp' ] < $to ) {
                    $current = (float) $values[ $index++ ][ 'Value' ];
                    $sum += $current;
                    $count++;
                }
                $series[] = $count > 0 ? round( $sum / $count, 3 ) : null;
            }
            $history[ $key ] = $series;
        }
        return count( $history ) > 1 ? $history : null;
    }

    private function TileReadState(): array
    {
        $state = json_decode($this->GetBuffer('TileState'), true);
        return is_array($state) ? $state : [];
    }
}
