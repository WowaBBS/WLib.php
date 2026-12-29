<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Class('/Archive/Lz4/DeCoder/Factory');

  Use WLib\UnitTest\Attr\A_DataProvider As DataProvider;

  Use \WLib\UnitTest\Assert;

  #[DataProvider('FactoryMethods')]
  Class Test_Archive_Lz4_DeCoder_Smoke Extends C_UnitTest_Case
  {
    #[DataProvider('MozLz4Cases')]
    Function TestMozLz4($Decoder, $Size, $Block, $Expected)
    {
      $Factory=$this->Object_GetLoader()->Create_Object('/Archive/Lz4/DeCoder/Factory', ['Debug'=>False]);
      $DeCoder=$Factory->Create($Decoder);
      Try
      {
        $Blob="mozLz40\0".pack('V', $Size).$Block;
        $Actual=$DeCoder->DeCode($Blob, 12, $Size);
        Return Assert::Same($Expected, $Actual, 'mozLz40 decoded payload');
      }
      Finally
      {
        $DeCoder->Dispose();
        $Factory->Dispose();
      }
    }

    Static Function MozLz4Cases():Array
    {
      Return [
        'literals_only'        => [5, "\x50hello", 'hello'],
        'match_basic'          => [8, "\x40ABCD".pack('v', 4), 'ABCDABCD'],
        'match_overlapping_rle'=> [6, "\x11A".pack('v', 1), 'AAAAAA'],
        'extended_literals'    => [16, "\xF0\x01".str_repeat('X', 16), str_repeat('X', 16)],
        'extended_match'       => [23, "\x4FABCD".pack('v', 4)."\x00", 'ABCD'.str_repeat('ABCD', 4).'ABC'],
        'empty_payload'        => [0, '', ''],
      ];
    }

    Static Function FactoryMethods():Array
    {
      $Factory=\WLib\Object\C_Loader::Get()->Create_Object('/Archive/Lz4/DeCoder/Factory', ['Debug'=>False]);
      $Decoders=$Factory->GetListNames();
      $Factory->Dispose();
      $Res=[];
      ForEach($Decoders As $Decoder)
        $Res[$Decoder]=[$Decoder];
      Return $Res;
    }
  }
